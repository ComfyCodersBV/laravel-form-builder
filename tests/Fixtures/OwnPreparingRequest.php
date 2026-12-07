<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use TranquilTools\FormBuilder\Concerns\UsesForm;
use TranquilTools\FormBuilder\FormConfig;

class OwnPreparingRequest extends FormRequest
{
    use UsesForm;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => 'abc',
        ]);

        $this->prepareFormInput();
    }

    protected function form(): FormConfig
    {
        return PreparingForm::make();
    }
}
