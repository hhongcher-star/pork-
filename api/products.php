<?php
http_response_code(501);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['error' => 'Not implemented in Phase 1'], JSON_UNESCAPED_UNICODE);
