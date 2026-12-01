<?php

declare(strict_types=1);

namespace App\Common\Validation;

use App\Common\Exceptions\AppException;
use App\Common\Exceptions\ValidationException;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Validation\ValidationInterface;

/**
 * Validates incoming request payloads against DTO validation rules using CI4 Validation service.
 */
final readonly class DtoValidator
{
    public function __construct(
        private ValidationInterface $validation,
    ) {}

    /**
     * @param array<string, mixed>  $data
     * @param array<string, mixed>  $rules
     * @param array<string, mixed>  $messages
     *
     * @return array<string, mixed>
     */
    public function validate(array $data, array $rules, array $messages = []): array
    {
        $this->validation->reset();
        $this->validation->setRules($rules, $messages);

        if (! $this->validation->run($data)) {
            /** @var array<string, string> $errors */
            $errors = $this->validation->getErrors();

            throw new ValidationException($errors);
        }

        return $this->validation->getValidated();
    }

    /**
     * @return array<string, mixed>
     */
    public function extractJsonPayload(IncomingRequest $request): array
    {
        $rawBody = trim($request->getBody() ?? '');
        if ($rawBody === '') {
            return [];
        }

        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw new AppException('Invalid JSON request body', 400);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
