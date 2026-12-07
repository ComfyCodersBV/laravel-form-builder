# A FormBuilder core package for Laravel

Define Laravel form configurations in PHP: schema, fields, validation and config. This package knows nothing about any
frontend — it produces a framework-agnostic JSON schema that a renderer consumes.

## You probably want the Vue package instead

Unless you are writing a renderer, install
**[tranquil-tools/laravel-vue-form-builder](https://gitlab.comfycoders.nl/tranquil-tools/laravel-vue-form-builder)**. It
requires this package, so you get both:

```bash
composer require tranquil-tools/laravel-vue-form-builder
```

**Full documentation lives at
[docs.comfycoders.nl](https://docs.comfycoders.nl/laravel-vue-form-builder)** — field types, validation, configuration
and Vue usage are documented there. This package ships no `docs/` directory on purpose: one documentation site, one
version stream, no duplication.

## What lives here

|                           |                                                                                            |
|---------------------------|--------------------------------------------------------------------------------------------|
| `src/`                    | `AbstractForm`, `FormConfig`, every field type (also `Step` for multi-step forms), validation rules, the `make:form` commands |
| `config/form-builder.php` | theme, required indicator, date display format, timezone, week start and week numbers, WYSIWYG defaults and sanitising, reCAPTCHA and key-value settings |
| `resources/lang/`         | translations used by PHP-side field labels                                                 |
| `stubs/`                  | templates for the generator commands                                                       |

The boundary rule: **what produces schema belongs here, what reads schema belongs in a renderer.**

## The schema contract

`FormConfig::SCHEMA_VERSION` is emitted as `schemaVersion` in every payload. A renderer compares it against the version
it supports and refuses to render rather than silently dropping a field type it does not recognise. Bump the major for
changes that would misrender in an older renderer, the minor for additions that can be ignored safely.

## Event listeners come from Vue

The schema is JSON, so a form class cannot carry a Vue listener. `->attributes()` throws an `InvalidArgumentException`
for keys starting with `@`, `:`, `v-on:` or `v-bind:`, instead of letting the renderer break the page. Attach handlers
in the renderer, in Vue through `fieldOverrides`:

```vue
<Form :schema="form" :field-overrides="{ preview: { onClick: () => (previewOpen = true) } }" />
```

A `Button` with `->emit('preview')` sends `emit`, so the renderer reports the click as a named event instead (in Vue:
`@button` on `<Form>`) and the form class shows the wiring.

## Conditions that validate

`->if('action', 'rebook')` (one value or a list) sends `when: {field, values}` for the renderer, plus an equivalent
`condition` expression for older renderers, and puts `exclude_unless:action,rebook` in front of the field's rules in
`getRules()`, `validate()` and `UsesForm`. On a `Section` or `Step` the rule covers every field inside it, and inside a
`Repeater` the other field is a sub-field of the same row (`exclude_unless:barrels.*.kind,full`). A field that depends
on a hidden field is hidden too: the chain goes to `when.also` and into the rules. A condition that a field shares with
an enclosing `Section`, `Step` or `Repeater` lands in its rules once. `->if('expression')` keeps working and adds no
rule.

## Reserved field names

The renderer keeps every value on Inertia's `useForm()` object, next to its own properties and methods. Serializing a
form throws an `InvalidArgumentException` for a field (or remove flag) named after one of them, such as `data`,
`errors`, `reset`, `query` or `transform`, instead of letting the field show and send that property. The list is
`FormConfig::RESERVED_FIELD_NAMES`. Dotted names and repeater sub-fields are not affected.

## Fields without a value

`BaseField::submitsValue()` is `false` for a field that only shows something, such as `Display`. `FormConfig` leaves
such a field out of `getRules()`, `validate()`, the defaults and the reserved-name check, in sections and repeaters
too. A renderer leaves it out of the payload.

## Repeater rows

`->min(1)` and `->max(3)` on a `Repeater` add `min:1` and `max:3` after its `array` rule, so the server checks the
number of rows too.

Every sub-field of a `Repeater` that submits a value gets a rule key, also without rules (`'rows.*.note' => []`), as a
field of the form does. Laravel keeps only keys with a rule in the validated data, so a sub-field without rules was
dropped from each row.

A `Section` inside a repeater row only groups its fields: they get rules as if they sat in the row itself
(`rows.*.email`), with their conditions read from the same row. The form, a `Section` and a `Repeater` row build
their rules with the same pass, `FieldTree::rules()`.

`validate()` prepares and normalizes the fields of each row as it does the fields of the form, sections in the row
included: `Tags` becomes a list, a `Date` with a `timezone()` moves to the application timezone and `Money` becomes
an integer or `null`.

`getAttributes()` names the sub-fields of each row as well: with `labelsAsAttributes()` a sub-field `name` labelled
"Name" adds `'rows.*.name' => 'Name'`.

`->uniqueInRepeater()` on a `Select` in a repeater row sends `uniqueInRepeater: true`, so the renderer hides an option
that another row already chose in the same field. It adds no rule: to refuse a value chosen twice on the server, add
`distinct` to the sub-field yourself (`->rules(['distinct'])`). `->uniqueInRepeater(false)` removes the flag again.

## Date display format

`'dates' => ['display_format' => 'DD-MM-YYYY']` in `config/form-builder.php` sends that `format` for every `Date` and
`DateTime` field without its own `->format()`. `->format()` on a field wins. `null` (the default) sends no format, so
the renderer shows the date the way the browser does.

## Week start and week numbers

`->weekNumbers()` sends `weekNumbers: true`, so the renderer shows the ISO 8601 week number in front of every calendar
row. `'dates' => ['week_starts_on' => 1, 'week_numbers' => true]` in `config/form-builder.php` turns on a Monday start
and week numbers for every `Date` and `DateTime` field. `->weekStartsOn()` and `->weekNumbers(false)` on a field win.
`week_starts_on` `null` (the default) sends no `weekStartsOn`, so the renderer starts on Sunday as before.

## Marked dates

`->markedDatesUrl('/calendar/marked')` sends `markedDatesUrl`. The renderer fetches the marked days from that URL when
the picker opens for the first time and expects a JSON list of `{from: 'Y-m-d', to: 'Y-m-d'|null, variant?, label?}`.
`'dates' => ['marked_dates_route' => 'calendar.marked']` in `config/form-builder.php` sends that route's URL as
`markedDatesUrl` for every `Date` and `DateTime` field. A route name, because a config file cannot call `route()`. A
field's own `->markedDatesUrl()` wins, and `->markedDatesUrl(null)` turns it off for that field. The URL is relative to
the host, and the route is resolved when the schema is built, so build forms after the routes are loaded. A route name
that does not exist, or a route that needs parameters, throws an `InvalidArgumentException` from `toSchema()`.
`->markedDates([...])` sends a fixed list in the same shape as `markedDates`: a `Y-m-d` string or date object marks one
day, an array takes `from`, an optional `to`, `variant` and `label`. Calling it again adds to the list. A `from` or `to`
that is not a date, or whose `Y-m-d` part is not a real day such as `2026-02-30`, throws an `InvalidArgumentException`.
Marked days stay selectable; to block a day use `->disabledDates()`.

## Min and max dates from another field

`DateTime::make('ends_at')->minDateFrom('starts_at')` sends `minDateFrom: 'starts_at'`. The renderer disables every day
before the day of the current `starts_at` value; that day itself stays selectable. `->maxDateFrom('deadline_at')` does
the same for the days after. Next to a fixed `->minDate()` or `->maxDate()` the stricter of the two wins, and an empty or
unreadable other field falls back to the fixed bound or to no limit. The other field's value is never changed. Inside a
repeater the name points to a field in the same row.

The bound is a calendar day, not a moment: an end time before the start time on the same day is allowed. Validate
that with your own rule, such as `after:starts_at`. With `->validateBounds()` (or `dates.validate_bounds`) the server
checks the same day bound as the renderer.

## Button icons

`->icon('archive')` on a `Button`, `Submit` or `DeleteButton` sends `icon`: the name of an icon the renderer resolves
itself, so the schema stays JSON. `'buttons' => ['submit_icon' => 'save']` in `config/form-builder.php` gives every
`Submit` that icon. A submit button's own `->icon()` wins, and `->icon(null)` drops the icon for that button. The
default, `null`, sends nothing new.

## Classes on a field

`->wrapperClass()` replaces the classes of the wrapper around a field's label, control, help and error. `->class()` is
its older name and keeps working. `->inputClass()` adds classes to the control itself (input, select trigger,
checkbox, button). In the schema they are `className` and `inputClassName`.

## Conditional setters

Every field has `->when()` and `->unless()` (Laravel's `Conditionable`), so a setter can depend on a condition without
breaking the chain. Setters such as `->help()` do not take `null`:

```php
Password::make('password')
    ->when($hasPassword, fn (Password $field) => $field->help('The stored password is kept.'));
```

## Sanitising WYSIWYG html

A `Wysiwyg` field stores the html its editor submits as is, so render it only after you cleaned it. `->sanitize()` lets
the field clean it on the server with [symfony/html-sanitizer](https://symfony.com/doc/current/html_sanitizer.html).
`'wysiwyg' => ['sanitize' => true]` in `config/form-builder.php` turns it on for every `Wysiwyg` field, and
`->sanitize(false)` turns it off for one field again. It is off by default, so nothing changes until you opt in.

```php
Wysiwyg::make('body')->sanitize()
```

The rules of the field see the submitted html. The sanitised html is what `$form->validate()` and
`$form->normalizeValues()` return, also for a `Wysiwyg` inside a `Repeater` or `Translatable`. So `required` passes for
`<script>alert(1)</script>` and the field still returns `''`. A `FormRequest` with `UsesForm` returns the sanitised
html from `$request->validated()` and `$request->safe()` as well. `null`, `''` and values that are not a string are
returned unchanged.

The default allowlist keeps what Quill and Trix produce: `p`, `div`, `h1` to `h3`, `blockquote`, `pre`, `code`, `ul`,
`ol`, `li`, `span`, `strong`, `b`, `em`, `i`, `u`, `s`, `del`, `sub`, `sup` and `br`. Links keep `href`, `rel` and
`target`, with an `http`, `https`, `mailto` or `tel` link or a relative path. Images keep `src` and `alt`, with an
`http` or `https` source, a relative path or a PNG, JPEG, GIF or WebP `data:image/` url. A protocol-relative url
(`//example.com/a.png`) counts as a relative path and stays. A `class` keeps only Quill's alignment, indent, size, font
and direction classes (`ql-align-center`, `ql-indent-1`, `ql-size-large`, `ql-font-serif`, `ql-direction-rtl`).
Everything else goes: `script`, `style`, `iframe`, `object`, event handlers, `style` attributes (so Quill's text and
background colours and the alignment of HugeRTE and Jodit too) and other classes. An element that is not on the list
goes with its content, such as an `h4` or a `table`: add it to your own allowlist when an editor produces it. Content of
any length is cleaned without being cut off.

The sanitiser writes the html back in its own form: an empty element closes itself (`<br />`), `&nbsp;` becomes the
character itself and characters such as `@`, `=` and `+` become entities. The html renders the same and a second pass
changes nothing.

Build your own allowlist with an `HtmlSanitizerConfig`, starting from the default or from scratch. `->sanitizer()` sets
it for one field and turns sanitising on. `'wysiwyg' => ['sanitizer' => ...]` sets it for every field: an invokable
class (resolved from the container) or a callable that returns the config. A closure in the config file breaks
`php artisan config:cache`, so use the invokable class there. The field builds its sanitiser once and reads the config
the first time it cleans a value.

```php
class ArticleSanitizerConfig
{
    public function __invoke(): HtmlSanitizerConfig
    {
        return Wysiwyg::defaultSanitizerConfig()->allowElement('hr');
    }
}
```

A config that you build from scratch cuts input off at 20,000 characters, Symfony's default. Call
`->withMaxInputLength(-1)` on it to clean content of any length.

## Form requests

`getRules()` and the schema `rules` put `bail` and `exclude_*` first, then the presence rules (`required`, every
`required_*` presence rule, `filled`, `nullable` and `sometimes`), then the other rules of a field, in the order they
were added. So `->required()->rules(['string'])` reports "is required" for an empty field, not the `string` message.

`TranquilTools\FormBuilder\Concerns\UsesForm` builds the form once and answers both `rules()` and `attributes()` of a
`FormRequest` from it. `php artisan make:form-request BookingRequest --form=BookingForm` generates a request like this, plus an
`authorize()` that returns `true`:

```php
class BookingRequest extends FormRequest
{
    use UsesForm;

    protected function form(): FormConfig
    {
        return BookingForm::make();
    }
}
```

`$request->validated()` and `$request->safe()` return the values normalized by the form, like
`$form->normalizeValues()`: sanitised `Wysiwyg` html, `Money` as an integer or `null`, a `Date` with a `timezone()` in
the application timezone, `Tags` as a list, and the fields inside a `Repeater` or `Translatable` likewise.
`validated('key', $default)` and `safe(['key'])` work as in Laravel. The values are normalized once per validation.
Passing them through `$form->normalizeValues()` again changes nothing, so code that still does so keeps working.

Before the rules run, `UsesForm` prepares the input the way `$form->validate()` does: `uppercase()` on a `Text`, a
`Tags` value sent as `"a, b"` split into a list, and the fields inside a `Repeater` row. A request that defines its own
`prepareForValidation()` replaces the one of the trait, so it calls `$this->prepareFormInput()` itself:

```php
protected function prepareForValidation(): void
{
    $this->merge([
        'slug' => Str::slug($this->input('title')),
    ]);

    $this->prepareFormInput();
}
```

`$form->prepareInput($request)` does the same for any request.

## Error bags

`$form->errorBag('newsletter')` sends `errorBag` in the schema and makes `validate()` put its errors in that bag, so
two forms with the same field names on one page keep their errors apart. Without a bag the errors stay in the default
bag. A `FormRequest` with `UsesForm`, such as one made by `make:form-request`, uses the bag of its form too.

## Namespace

The namespace is `TranquilTools\FormBuilder\` and did **not** change when this package was extracted from the Vue
renderer, so `use TranquilTools\FormBuilder\Fields\Text;` keeps working. Exactly one installed package may claim that
namespace: this one.

## Credits

Built by [ComfyCoders BV](https://comfycoders.nl). Licensed under MIT — see [LICENSE.md](LICENSE.md).
