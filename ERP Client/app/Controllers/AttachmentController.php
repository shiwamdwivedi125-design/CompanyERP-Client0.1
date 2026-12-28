<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\FileUploadService;

final class AttachmentController
{
    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            $type = $r->str('attachable_type', 'invoice');
            $id = $r->int('attachable_id');
            $file = $r->file('document');
            if (!$file || $id <= 0) {
                throw new \RuntimeException('Select a valid document to upload.');
            }
            $stored = FileUploadService::store($file, $type . 's');
            $attId = Database::insert('attachments', [
                'company_id'      => $co,
                'attachable_type' => $type,
                'attachable_id'   => $id,
                'original_name'   => $stored['original_name'],
                'stored_path'     => $stored['stored_path'],
                'mime_type'       => $stored['mime_type'],
                'file_size'       => $stored['file_size'],
                'uploaded_by'     => Auth::id(),
                'created_at'      => Database::now(),
                'updated_at'      => Database::now(),
            ]);
            AuditLogger::log('attachment.uploaded', 'attachments', $attId, "Uploaded {$stored['original_name']} to {$type} #{$id}");
            Response::back('success', "File '{$stored['original_name']}' uploaded securely.");
        } catch (\Throwable $e) {
            Response::back('danger', $e->getMessage());
        }
    }

    public function download(Request $r): void
    {
        $co = current_company_id();
        $att = Database::selectOne('SELECT * FROM attachments WHERE id = ? AND company_id = ?', [(int) $r->params['id'], $co]);
        if (!$att) {
            Response::abort(404, 'Attachment not found.');
        }
        $path = FileUploadService::validatePath((string) $att['stored_path']);
        Response::download((string) file_get_contents($path), (string) $att['original_name'], (string) $att['mime_type'], true);
    }
}
