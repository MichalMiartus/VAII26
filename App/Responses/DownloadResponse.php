<?php

namespace App\Responses;

use Framework\Http\Responses\Response;

class DownloadResponse extends Response
{
    public function __construct(
        private string $content,
        private string $filename
    ) {
    }

    protected function generate(): void
    {
        header('Content-Type: application/octet-stream');

        header(
            "Content-Disposition: attachment; filename=\"priloha\"; filename*=UTF-8''"
            . rawurlencode($this->filename)
        );

        header('Content-Length: ' . strlen($this->content));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');

        echo $this->content;
    }
}