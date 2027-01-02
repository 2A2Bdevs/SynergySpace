<?php
declare(strict_types=1);
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Services/BookingService.php';
require_once __DIR__ . '/../Helpers/BookingUpdates.php';

final class BookingController
{
    public function __construct(private BookingService $service) {}
    private function post(string $key): string
    {
        $v=$_POST[$key]??'';
        if (!is_string($v)) throw new InvalidArgumentException('Invalid form input.');
        return $v;
    }
    private function positive(mixed $value,string $label): int
    {
        $n=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if ($n===false) throw new InvalidArgumentException('Choose a valid '.$label.'.');
        return $n;
    }
    private function error(Throwable $e): string
    {
        if ($e instanceof InvalidArgumentException || $e instanceof DomainException) return $e->getMessage();
        error_log('Phase 6 booking failure: '.get_class($e));
        return 'Could not complete the booking operation. Check the Phase 6 and 6C migrations and try again.';
    }

    public function request(): array
    {
        $userId=AuthMiddleware::userId();
        $id=filter_input(INPUT_GET,'workspace_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $date=is_string($_GET['date']??null)?$_GET['date']:BookingRules::now()->format('Y-m-d');
        $input=[]; $quote=null; $error='';
        try {
            if (!$id) throw new InvalidArgumentException('Choose a workspace first.');
            if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
                AuthSession::requireCsrf();
                $action=$this->post('action');
                $input=['type'=>$this->post('type'),'start'=>$this->post('start'),'end'=>$this->post('end'),
                    'party'=>$this->post('party'),'notes'=>$this->post('notes'),
                    'payment_choice'=>$this->post('payment_choice')?:'venue'];
                if ($this->post('midnight')==='1') $input['end']='24:00';
                $party=$this->positive($input['party'],'number of people');
                if ($action==='review') {
                    $quote=$this->service->quote($userId,$id,$date,$input['type'],$input['start'],$input['end'],$party,$input['notes'],$input['payment_choice']);
                } elseif ($action==='confirm') {
                    $bookingId=$this->service->create($userId,$id,$date,$input['type'],$input['start'],$input['end'],$party,$input['notes'],$this->post('expected_amount'),$input['payment_choice']);
                    AuthSession::flash('Booking #'.$bookingId.' submitted. Status: Pending. Eligible requests are automatically approved after 30 minutes.',true);
                    header('Location: /SynergySpace/public/my-bookings.php',true,303); exit;
                } else throw new InvalidArgumentException('Unknown booking action.');
            }
        } catch(Throwable $e) { $error=$this->error($e); }
        try {
            $day=$id?$this->service->day($id,$date,$userId,BookingRules::now()):null;
        } catch(Throwable $e) { $day=null; $error=$error?:$this->error($e); $quote=null; }
        return ['day'=>$day,'quote'=>$quote,'error'=>$error,'input'=>$input,'id'=>$id,'date'=>$date];
    }

    public function history(bool $owner): array
    {
        $userId=AuthMiddleware::userId();
        $filter=is_string($_GET['status']??null)?$_GET['status']:'all';
        if (!in_array($filter,array_merge(['all'],BookingRules::STATUSES),true)) $filter='all';
        $workspace=$owner?(filter_input(INPUT_GET,'workspace_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0):0;
        $page=filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:1;
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            try {
                AuthSession::requireCsrf();
                BookingUpdates::sync(getDatabaseConnection(),$userId);
                $action=$this->post('action');
                $this->service->change($userId,$this->positive($this->post('booking_id'),'booking'),$owner,$action);
                AuthSession::flash($action==='pay_demo'?'Demo payment recorded. No real money was charged.':'Booking updated successfully.',true);
            } catch(Throwable $e) { AuthSession::flash($this->error($e),false); }
            $query=http_build_query(array_filter(['status'=>$filter,'workspace_id'=>$workspace,'page'=>$page]));
            header('Location: /SynergySpace/public/'.($owner?'booking-requests.php':'my-bookings.php').'?'.$query,true,303); exit;
        }
        BookingUpdates::sync(getDatabaseConnection(),$userId);
        return $this->service->listing($userId,$owner,$filter,$workspace,$page)+['owner'=>$owner,'filter'=>$filter,
            'workspace_filter'=>$workspace,'flash'=>AuthSession::pullFlash()];
    }
}
