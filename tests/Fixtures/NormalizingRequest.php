<?php

declare(strict_types=1);

namespace TranquilTools\FormBuilder\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use TranquilTools\FormBuilder\Concerns\UsesForm;
use TranquilTools\FormBuilder\FormConfig;

class NormalizingRequest extends FormRequest
{
    use UsesForm;

    public function normalizedAgain(): array
    {
        return $this->builtForm()->normalizeValues($this->validated());
    }

    protected function form(): FormConfig
    {
        return NormalizingForm::make();
    }
}
