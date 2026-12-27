<?php

return [
    // Enable the full policy only after testing every screen against the report-only header.
    'csp_enforce' => env('SECURITY_CSP_ENFORCE', false),
];
