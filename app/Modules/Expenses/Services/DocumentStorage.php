<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Services;

use App\Models\User;
use App\Modules\Expenses\Models\Document;
use App\Modules\Expenses\Models\ExpenseRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DocumentStorage
{
    public function store(ExpenseRequest $owner, UploadedFile $file, User $user): Document
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $companyId = $owner->company_id;
        $ownerKey = $owner->uuid;

        $path = sprintf(
            'companies/%d/documents/%s/%s.%s',
            $companyId,
            $ownerKey,
            (string) Str::uuid7(),
            $ext,
        );

        Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));
        $absolute = Storage::disk('local')->path($path);
        $hash = hash_file('sha256', $absolute);

        $document = new Document([
            'disk' => 'local',
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => (string) $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
            'content_hash' => $hash,
            'uploaded_by' => $user->id,
        ]);
        $owner->documents()->save($document);

        return $document;
    }
}
