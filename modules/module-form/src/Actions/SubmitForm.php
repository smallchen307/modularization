<?php

namespace Modules\Form\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Http\Request;
use Modules\Form\Models\Form;
use Modules\Form\Models\FormSubmission;

class SubmitForm
{
    /**
     * Validate the incoming data against the form schema, persist a submission,
     * and emit the form.submitted event.
     *
     * @throws DomainException when form is inactive or validation fails
     */
    public function handle(Form $form, array $data, Request $request): FormSubmission
    {
        if (! $form->is_active) {
            throw new DomainException(ErrorCodes::FORBIDDEN, 'This form is not accepting submissions.', 403);
        }

        $errors = $this->validateAgainstSchema($form->schema ?? [], $data);

        if (! empty($errors)) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Validation failed.', 422);
        }

        // Whitelist incoming payload to schema-declared fields only —
        // protects against extra-field exfiltration and stored-XSS via
        // unsanitized junk that would otherwise hit the admin viewer.
        $allowed = array_column($form->schema ?? [], 'name');
        $clean = array_intersect_key($data, array_flip($allowed));

        /** @var FormSubmission $submission */
        $submission = FormSubmission::create([
            'form_id'      => $form->id,
            'data'         => $clean,
            'ip'           => $request->ip(),
            'user_agent'   => substr((string) $request->userAgent(), 0, 500),
            'submitted_by' => $request->user()?->id,
            'submitted_at' => now(),
        ]);

        EventBus::emit('form.submitted', [
            'form_id'       => $form->id,
            'slug'          => $form->slug,
            'submission_id' => $submission->id,
        ]);

        return $submission;
    }

    /**
     * Validate the submitted data fields against the form schema definition.
     * Returns an associative array of field => [messages] on failure, empty on success.
     *
     * @param  array<int, array{name:string, type:string, required?:bool, max?:int}>  $schema
     * @param  array<string, mixed>  $data
     * @return array<string, string[]>
     */
    public function validateAgainstSchema(array $schema, array $data): array
    {
        $errors = [];

        foreach ($schema as $field) {
            $name     = $field['name'] ?? '';
            $type     = $field['type'] ?? 'text';
            $required = $field['required'] ?? false;
            $max      = $field['max'] ?? null;

            $value = $data[$name] ?? null;

            // Required check
            if ($required && ($value === null || $value === '')) {
                $errors[$name][] = "The {$name} field is required.";
                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            // Type check
            if ($type === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$name][] = "The {$name} field must be a valid email address.";
            }

            if ($type === 'number' && ! is_numeric($value)) {
                $errors[$name][] = "The {$name} field must be a number.";
            }

            // Max length check for text-like fields
            if ($max !== null && is_string($value) && mb_strlen($value) > $max) {
                $errors[$name][] = "The {$name} field must not exceed {$max} characters.";
            }
        }

        return $errors;
    }
}
