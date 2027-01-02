<?php
declare(strict_types=1);

/**
 * Builds an explicit deletion plan for the project's current 29-table schema.
 * Identifiers used here are all hard-coded; only numeric IDs are parameterized.
 */
class UserDeletion
{
    public function __construct(private PDO $database)
    {
    }

    private function rows(string $table, string $fields, string $where, array $params, bool $lock = false): array
    {
        $statement = $this->database->prepare(
            "SELECT $fields FROM $table WHERE ($where)" . ($lock ? ' FOR UPDATE' : '')
        );
        $statement->execute($params);
        return $statement->fetchAll();
    }

    private function ids(string $table, string $primaryKey, array $scope, bool $lock): array
    {
        $rows = $this->rows($table, $primaryKey, $scope[0], $scope[1], $lock);
        $ids = array_map('strval', array_column($rows, $primaryKey));
        sort($ids, SORT_STRING);
        return $ids;
    }

    public static function inScope(string $column, array $values): array
    {
        if (!$values) {
            return ['1 = 0', []];
        }
        return [$column . ' IN (' . implode(',', array_fill(0, count($values), '?')) . ')', $values];
    }

    public static function orScope(array ...$scopes): array
    {
        $clauses = [];
        $params = [];
        foreach ($scopes as [$where, $values]) {
            $clauses[] = '(' . $where . ')';
            array_push($params, ...$values);
        }
        return [implode(' OR ', $clauses), $params];
    }

    private static function typedScope(string $typeColumn, string $idColumn, string $type, array $ids): array
    {
        [$where, $params] = self::inScope($idColumn, $ids);
        return ["$typeColumn = ? AND ($where)", array_merge([$type], $params)];
    }

    private function countScope(string $table, array $scope): int
    {
        $statement = $this->database->prepare("SELECT COUNT(*) FROM $table WHERE (" . $scope[0] . ')');
        $statement->execute($scope[1]);
        return (int) $statement->fetchColumn();
    }

    public function collect(int $userId, bool $lock = false): array
    {
        $user = [(string) $userId];
        $ownWorkspace = self::inScope('owner_id', $user);
        $ownProject = self::inScope('owner_id', $user);
        $ids = [];
        $ids['workspaces'] = $this->ids('workspaces', 'workspace_id', $ownWorkspace, $lock);
        $ids['projects'] = $this->ids('projects', 'project_id', $ownProject, $lock);
        $workspace = self::inScope('workspace_id', $ids['workspaces']);
        $project = self::inScope('project_id', $ids['projects']);

        $bookingScope = self::orScope(self::inScope('tenant_id', $user), $workspace);
        $ids['bookings'] = $this->ids('bookings', 'booking_id', $bookingScope, $lock);
        $booking = self::inScope('booking_id', $ids['bookings']);
        $ids['payments'] = $this->ids('payments', 'payment_id', $booking, $lock);

        $ids['conversations'] = $this->ids('conversations', 'conversation_id', self::inScope('created_by', $user), $lock);
        $conversation = self::inScope('conversation_id', $ids['conversations']);
        $ids['messages'] = $this->ids('messages', 'message_id',
            self::orScope(self::inScope('sender_id', $user), $conversation), $lock);

        $ids['connections'] = $this->ids('connections', 'connection_id',
            self::orScope(self::inScope('user_one_id', $user), self::inScope('user_two_id', $user),
                $workspace, self::inScope('booking_one_id', $ids['bookings']), self::inScope('booking_two_id', $ids['bookings'])), $lock);
        $ids['reviews'] = $this->ids('reviews', 'review_id',
            self::orScope(self::inScope('reviewer_id', $user), self::inScope('reviewed_user_id', $user), $workspace, $booking), $lock);
        $ids['project_applications'] = $this->ids('project_applications', 'application_id',
            self::orScope(self::inScope('applicant_id', $user), $project), $lock);

        $images = $this->rows('workspace_images', 'image_id, image_path', $workspace[0], $workspace[1], $lock);
        $profiles = $this->rows('user_profiles', 'profile_id, profile_image', 'user_id = ?', $user, $lock);
        $ids['workspace_images'] = array_map('strval', array_column($images, 'image_id'));
        $ids['user_profiles'] = array_map('strval', array_column($profiles, 'profile_id'));
        sort($ids['workspace_images'], SORT_STRING);
        sort($ids['user_profiles'], SORT_STRING);

        // Clean typed references even when they are not foreign keys.
        $entities = ['user' => $user, 'workspace' => $ids['workspaces'], 'project' => $ids['projects']];
        $interactionScopes = [self::inScope('user_id', $user)];
        $recommendationScopes = [self::inScope('user_id', $user)];
        foreach ($entities as $type => $entityIds) {
            $interactionScopes[] = self::typedScope('entity_type', 'entity_id', $type, $entityIds);
            $recommendationScopes[] = self::typedScope('recommended_type', 'recommended_id', $type, $entityIds);
        }
        $ids['user_interactions'] = $this->ids('user_interactions', 'interaction_id', self::orScope(...$interactionScopes), $lock);
        $ids['recommendations'] = $this->ids('recommendations', 'recommendation_id', self::orScope(...$recommendationScopes), $lock);

        $notificationEntities = array_merge($entities, [
            'booking' => $ids['bookings'], 'payment' => $ids['payments'],
            'connection' => $ids['connections'], 'conversation' => $ids['conversations'],
            'message' => $ids['messages'], 'review' => $ids['reviews'],
            'project_application' => $ids['project_applications'], 'application' => $ids['project_applications'],
            'workspace_image' => $ids['workspace_images'], 'profile' => $ids['user_profiles'],
            'user_profile' => $ids['user_profiles']
        ]);
        $notificationScopes = [self::inScope('user_id', $user)];
        foreach ($notificationEntities as $type => $entityIds) {
            $notificationScopes[] = self::typedScope('related_type', 'related_id', $type, $entityIds);
        }
        $ids['notifications'] = $this->ids('notifications', 'notification_id', self::orScope(...$notificationScopes), $lock);

        $ids['moderation_cases']=$this->ids('moderation_cases','case_id',self::orScope(self::inScope('reporter_id',$user),self::inScope('target_id',$user),$workspace,$booking),$lock);
        $ids['moderation_restrictions']=$this->ids('moderation_restrictions','restriction_id',self::inScope('user_id',$user),$lock);
        $counts = [];
        foreach ($ids as $table => $values) {
            $counts[$table] = count($values);
        }
        // These relationship rows are removed by existing ON DELETE CASCADE constraints.
        foreach ([
            'user_roles' => self::inScope('user_id', $user),
            'user_skills' => self::inScope('user_id', $user),
            'user_interests' => self::inScope('user_id', $user),
            'workspace_amenities' => $workspace,
            'workspace_availability' => $workspace,
            'workspace_opening_hours' => $workspace,
            'project_required_skills' => $project,
            'project_members' => self::orScope(self::inScope('user_id', $user), $project),
            'conversation_members' => self::orScope(self::inScope('user_id', $user), $conversation),
            'user_email_verifications' => self::inScope('user_id', $user)
        ] as $table => $scope) {
            $counts[$table] = $this->countScope($table, $scope);
        }
        $counts['users'] = 1;
        ksort($counts);

        // Payments for unrelated bookings stay; their confirmer foreign key becomes NULL.
        $confirmed = $this->ids('payments', 'payment_id', self::inScope('confirmed_by', $user), $lock);
        $detached = array_values(array_diff($confirmed, $ids['payments']));
        $otherTenants = 0;
        if ($ids['bookings']) {
            $otherTenants = $this->countScope('bookings', self::orScope($workspace));
            $ownOnOwned = $this->countScope('bookings', [
                '(' . $workspace[0] . ') AND tenant_id = ?', array_merge($workspace[1], $user)
            ]);
            $otherTenants -= $ownOnOwned;
        }
        $paths = array_merge(array_column($images, 'image_path'), array_column($profiles, 'profile_image'));
        $paths = array_values(array_unique(array_filter($paths, static fn ($path) => is_string($path) && $path !== '')));
        sort($paths, SORT_STRING);
        return [
            'ids' => $ids, 'counts' => $counts, 'paths' => $paths,
            'detached_payments' => count($detached), 'detached_payment_ids' => $detached,
            'other_tenant_bookings' => $otherTenants,
            'signature' => hash('sha256', json_encode([$userId, $ids, $counts, $paths, $detached, $otherTenants], JSON_THROW_ON_ERROR))
        ];
    }

    private function deleteIds(string $table, string $key, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $chunk) {
            [$where, $params] = self::inScope($key, $chunk);
            $statement = $this->database->prepare("DELETE FROM $table WHERE $where");
            $statement->execute($params);
            if ($statement->rowCount() !== count($chunk)) {
                throw new RuntimeException('The deletion plan changed. No records were deleted.');
            }
        }
    }

    /**
     * Verify the cascading relationships we rely on, and fail closed if a later
     * module adds an unplanned foreign key to any row that this service deletes.
     */
    public function assertSchema(): void
    {
        if ((int) $this->database->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn() !== 1) {
            throw new DomainException('Enable foreign key checks before permanent deletion.');
        }

        $expected = [
            'users' => [
                'user_profiles.user_id' => 'CASCADE', 'user_roles.user_id' => 'CASCADE',
                'user_skills.user_id' => 'CASCADE', 'user_interests.user_id' => 'CASCADE',
                'user_email_verifications.user_id' => 'CASCADE',
                'moderation_cases.reporter_id'=>'CASCADE','moderation_cases.target_id'=>'CASCADE','moderation_cases.reviewed_by'=>'SET NULL',
                'moderation_restrictions.user_id'=>'CASCADE','moderation_restrictions.actor_id'=>'SET NULL','moderation_restrictions.closed_by'=>'SET NULL',
                'workspaces.owner_id' => null, 'bookings.tenant_id' => null,
                'payments.confirmed_by' => 'SET NULL',
                'connections.user_one_id' => null, 'connections.user_two_id' => null,
                'conversations.created_by' => null, 'conversation_members.user_id' => 'CASCADE',
                'messages.sender_id' => null, 'projects.owner_id' => null,
                'project_members.user_id' => 'CASCADE', 'project_applications.applicant_id' => 'CASCADE',
                'reviews.reviewer_id' => null, 'reviews.reviewed_user_id' => null,
                'notifications.user_id' => null, 'user_interactions.user_id' => null,
                'recommendations.user_id' => null
            ],
            'workspaces' => [
                'workspace_images.workspace_id' => 'CASCADE', 'workspace_amenities.workspace_id' => 'CASCADE',
                'workspace_availability.workspace_id' => 'CASCADE', 'workspace_opening_hours.workspace_id' => 'CASCADE',
                'bookings.workspace_id' => null, 'moderation_cases.workspace_id'=>'CASCADE',
                'connections.workspace_id' => null, 'reviews.workspace_id' => null
            ],
            'bookings' => [
                'payments.booking_id' => null, 'moderation_cases.booking_id'=>'CASCADE', 'connections.booking_one_id' => null,
                'connections.booking_two_id' => null, 'reviews.booking_id' => null
            ],
            'moderation_cases'=>['moderation_restrictions.case_id'=>'SET NULL'],
            'moderation_restrictions'=>[],
            'conversations' => [
                'conversation_members.conversation_id' => 'CASCADE', 'messages.conversation_id' => null
            ],
            'projects' => [
                'project_required_skills.project_id' => 'CASCADE', 'project_members.project_id' => 'CASCADE',
                'project_applications.project_id' => 'CASCADE'
            ]
        ];
        $affectedTables = array_merge(array_keys($expected), [
            'user_profiles', 'user_roles', 'user_skills', 'user_interests', 'user_email_verifications',
            'workspace_images', 'workspace_amenities', 'workspace_availability', 'workspace_opening_hours', 'payments',
            'connections', 'conversation_members', 'messages', 'project_required_skills',
            'project_members', 'project_applications', 'reviews', 'notifications',
            'user_interactions', 'recommendations'
        ]);

        $statement = $this->database->query(
            'SELECT k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                 ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
                 AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
             WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_SCHEMA = DATABASE()'
        );
        $seen = [];
        foreach ($statement->fetchAll() as $relation) {
            $parent = $relation['REFERENCED_TABLE_NAME'];
            if (!in_array($parent, $affectedTables, true)) {
                continue;
            }
            $child = $relation['TABLE_NAME'] . '.' . $relation['COLUMN_NAME'];
            if (!isset($expected[$parent]) || !array_key_exists($child, $expected[$parent])) {
                throw new DomainException('An unplanned foreign key references ' . $parent . ': ' . $child . '. Update the deletion plan before purging accounts.');
            }
            $seen[$parent][$child] = $relation['DELETE_RULE'];
        }
        foreach ($expected as $parent => $children) {
            foreach ($children as $child => $rule) {
                if ($rule !== null && ($seen[$parent][$child] ?? null) !== $rule) {
                    throw new DomainException('Expected ' . $rule . ' constraint missing for ' . $child . '. Check the Phase 1–5 relationship definitions.');
                }
            }
        }
    }

    public function execute(int $userId, array $plan): void
    {
        $this->assertSchema();
        // Delete restricted children first. Existing cascades remove the dependent join rows.
        $order = [
            'notifications' => 'notification_id',
            'user_interactions' => 'interaction_id',
            'recommendations' => 'recommendation_id',
            'reviews' => 'review_id',
            'connections' => 'connection_id',
            'moderation_restrictions'=>'restriction_id',
            'moderation_cases'=>'case_id',
            'payments' => 'payment_id',
            'bookings' => 'booking_id',
            'messages' => 'message_id',
            'conversations' => 'conversation_id',
            'projects' => 'project_id',
            'workspaces' => 'workspace_id'
        ];
        foreach ($order as $table => $key) {
            $this->deleteIds($table, $key, $plan['ids'][$table]);
        }
        $this->deleteIds('users', 'user_id', [(string) $userId]);
    }

    public function removeUnreferencedFiles(array $paths): int
    {
        $failures = 0;
        foreach ($paths as $path) {
            // Only remove ordinary uploaded image files inside the known upload folders.
            if (!preg_match('~^uploads/(workspaces|profiles)/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~iD', $path, $match)) {
                $failures++;
                continue;
            }
            $statement = $this->database->prepare('SELECT 1 FROM workspace_images WHERE image_path = ? UNION ALL SELECT 1 FROM user_profiles WHERE profile_image = ? LIMIT 1');
            $statement->execute([$path, $path]);
            if ($statement->fetchColumn() !== false) {
                continue;
            }
            $publicRoot = realpath(__DIR__ . '/../../public');
            $root = realpath(__DIR__ . '/../../public/uploads/' . $match[1]);
            $expectedRoot = $publicRoot === false ? '' : $publicRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $match[1];
            $file = __DIR__ . '/../../public/' . $path;
            if (!file_exists($file)) {
                continue;
            }
            $resolved = realpath($file);
            if ($root === false || $root !== $expectedRoot || $resolved === false || is_link($file) || dirname($resolved) !== $root || !is_file($resolved) || !@unlink($resolved)) {
                $failures++;
            }
        }
        return $failures;
    }
}
