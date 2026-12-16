<?php

return [
    'shared_drive_id' => env('GOOGLE_DRIVE_SHARED_DRIVE_ID', '0AM9s9yWNBQmZUk9PVA'),
    'service_account_email' => env('GOOGLE_DRIVE_SERVICE_ACCOUNT_EMAIL', 'erp-kampus-drive@erp-kampus-drive.iam.gserviceaccount.com'),
    'scope' => 'https://www.googleapis.com/auth/drive',
    'token_uri' => 'https://oauth2.googleapis.com/token',
    'api_base' => 'https://www.googleapis.com/drive/v3',
    'upload_base' => 'https://www.googleapis.com/upload/drive/v3',
];
