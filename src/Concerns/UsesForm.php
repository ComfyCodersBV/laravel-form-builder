<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\ValidatedInput;
use TranquilTools\FormBuilder\FormConfig;

trait UsesForm
{
    private ?FormConfig $builtForm = null;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $normalizedValidated = null;

    private ?Validator $normalizedValidator = null;

    abstract protected function form(): FormConfig;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->builtForm()->getRules();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->builtForm()->getAttributes();
    }

    /**
     * @param  array<int, string>|int|string|null  $key
     */
    public function validated($key = null, $default = null): mixed
    {
        return data_get($this->normalizedValidated(), $key, $default);
    }

    /**
     * @param  array<int, string>|null  $keys
     * @return ValidatedInput|array<string, mixed>
     */
    public function safe(?array $keys = null): ValidatedInput|array
    {
        $input = new ValidatedInput($this->normalizedValidated());

        if (is_null($keys)) {
            return $input;
        }

        return $input->only($keys);
    }

    protected function prepareForValidation(): void
    {
        $this->prepareFormInput();
    }

    protected function prepareFormInput(): void
    {
        $this->builtForm()->prepareInput($this);
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->errorBag = $this->builtForm()->getErrorBag() ?? $this->errorBag;

        parent::failedValidation($validator);
    }

    protected function builtForm(): FormConfig
    {
        return $this->builtForm ??= $this->form();
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedValidated(): array
    {
        if (! is_null($this->normalizedValidated) && $this->normalizedValidator === $this->validator) {
            return $this->normalizedValidated;
        }

        $this->normalizedValidated = $this->builtForm()->normalizeValues($this->validator->validated());
        $this->normalizedValidator = $this->validator;

        return $this->normalizedValidated;
    }
}
