<?php

namespace Modules\Email\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use Modules\Email\Models\EmailTemplate;

class UpsertEmailTemplate
{
    /**
     * Create a new template or update an existing one by id.
     */
    public function handle(?int $id, array $data): EmailTemplate
    {
        if ($id === null) {
            return EmailTemplate::create($data);
        }

        $template = EmailTemplate::find($id);

        if ($template === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Email template [{$id}] not found.",
                404,
            );
        }

        $template->fill($data)->save();

        return $template->fresh();
    }
}
