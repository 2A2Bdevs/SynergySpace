<?php
declare(strict_types=1);

// Development only. The local inbox simulates delivery in the user's session.
// Change to 'disabled' before exposing this project outside localhost.
// A real SMTP transport will be added in a later phase.
const EMAIL_MODE = 'local';
