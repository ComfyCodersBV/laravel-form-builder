# Changelog

All notable changes to `laravel-form-builder` will be documented in this file.

## 1.31.0 - 2026-12-07
* `FormConfig::prepareInput($request)` applies the per-field preparation of `validate()` to a request and returns it:
  `uppercase()` on a `Text`, a `Tags` string split into a list and the fields inside a `Repeater` row.
* A `FormRequest` with `UsesForm` prepares its input before the rules run, as `$form->validate()` does. A `Tags` value
  sent as `"a, b"` now passes the `array` rule, and `uppercase()` applies before the rules. A request with its own
  `prepareForValidation()` calls `$this->prepareFormInput()` to keep this.
* Behaviour change: such a request used to validate and return the submitted values as sent. A `Text` with
  `uppercase()` now reaches the rules and `validated()` in capitals, and a `Tags` string arrives as a list.
* `make:form-request` generates a request that uses `UsesForm` and returns the form from `form()`, next to
  `authorize()`. It gets the rules, attribute names, error bag, input preparation and normalized `validated()` of its
  form. A request generated before keeps working without the input preparation and normalization. Switch it to
  `UsesForm` by hand to get them. A published `stubs/form-request.stub` keeps generating the old request.

## 1.30.0 - 2026-12-07
* A `FormRequest` with `UsesForm` returns normalized values from `$request->validated()` and `$request->safe()`, as
  `$form->validate()` and `$form->normalizeValues()` do: sanitised `Wysiwyg` html, `Money` as an integer or `null`, a
  `Date` with a `timezone()` in the application timezone, `Tags` as a list, and the fields inside a `Repeater` or
  `Translatable` likewise. `validated('key', $default)` and `safe(['key'])` keep the Laravel behaviour.
* Behaviour change: `validated()` of such a request used to return the submitted values. A `Money` amount sent as
  `"1250"` now comes back as the integer `1250`, a `Date` with a `timezone()` comes back in the application timezone
  as `Y-m-d H:i:s`, an empty `Tags` field comes back as `[]` and a `Translatable` value holds every locale, with
  `null` for a locale that was not sent. Normalizing is idempotent, so code that already
  passes `validated()` through `$form->normalizeValues()` gets the same values as before.

## 1.29.0 - 2026-12-07
* `Wysiwyg::sanitize()` cleans the submitted html on the server with `symfony/html-sanitizer`, now a dependency. The
  sanitised html is what `validate()` and `normalizeValues()` return, the rules still see the submitted html.
  `form-builder.wysiwyg.sanitize` turns it on for every field and `sanitize(false)` turns it off for one. It is off by
  default, so nothing changes until you opt in.
* The default allowlist keeps the markup of Quill and Trix: paragraphs, `div`, `h1` to `h3`, quotes, code, lists,
  `span`, bold, italic, underline, strike, sub, sup, line breaks, links with an `http`, `https`, `mailto` or `tel` url
  or a relative path, and images with an `http` or `https` source, a relative path or a PNG, JPEG, GIF or WebP
  `data:image/` url. Of `class` only Quill's alignment, indent, size, font and direction classes stay. Scripts, styles,
  frames, event handlers and `style` attributes go, and so does any other element with its content. Content of any
  length is cleaned without being cut off.
* `Wysiwyg::sanitizer(HtmlSanitizerConfig $config)` sets an own allowlist for one field and turns sanitising on.
  `form-builder.wysiwyg.sanitizer` takes an invokable class or a callable that returns one for every field. Use the
  class in the config file: a closure there breaks `config:cache`.
  `Wysiwyg::defaultSanitizerConfig()` returns the default allowlist to build on.

## 1.28.2 - 2026-12-07
* `SafeHref::isSafeFileUrl()` only accepts a `data:` url for a raster image: `png`, `jpeg`, `gif`, `webp`, `avif`, `bmp`
  or `x-icon`. A `data:image/svg+xml` url counted as safe in any case and with any parameters, so the current file of a
  `File` or `Files` field could show an svg that runs a script. A `File` drops such a current file, a `Files` entry
  keeps its name without the url.

## 1.28.1 - 2026-12-07
* `Date::markedDates()` passed a date whose `Y-m-d` part is not a real day, such as `2026-02-30`, unchanged to the
  renderer, while `disabledDates()` and the min and max date rules refuse such a date. A marked date or range end
  that is not a real calendar day now throws the same `InvalidArgumentException` as other invalid marked dates.

## 1.28.0 - 2026-12-07
* `Select::uniqueInRepeater()` sends `uniqueInRepeater: true` in the schema, so the renderer hides an option from a
  select in a repeater row once another row chose it in the same field. The row's own value stays visible. It works
  with `multiple()`, `optionGroups()`, `searchable()` and `if()`. It is a help in the form only and adds no rule: add
  `distinct` to refuse a value chosen twice. `uniqueInRepeater(false)` removes the flag.

## 1.27.5 - 2026-12-07
* `DependentOption` and `DisabledOption` share the check of each submitted option through the internal
  `RejectsOptions` trait, which adds the protected `failOnRejectedOption()` to both rules. No behaviour change.
* `FieldTree::valueFields()` and the condition chain find the fields inside a section through one internal
  `FieldTree::layoutChildren()`. No behaviour change.

## 1.27.4 - 2026-12-07
* The calendar date helpers of `Date`, `AvailableDate` and `DateBounds` share one internal helper, and the weekday of
  a disabled date is read with Carbon. No behaviour change.

## 1.27.3 - 2026-12-07
* `Date::enableTime(false)` removes `enableTime` from the schema, the same as `range(false)` and `touchPicker(false)`.
  Before this it left an earlier `enableTime()` in place, so `DateTime::make('at')->enableTime(false)` still showed a
  time picker and validated as a date with a time.
* `Translatable` names a locale that `intl` does not know after its upper-cased code, the same as without `intl`: `xx`
  and `XX` give "XX", `xx_YY` gives "XX_YY". Before this `intl` echoed the language code back and the field turned it
  into "Xx", so the validation attribute read "Title (Xx)". Known languages keep their `intl` name.
* `KeyValue` reads the `form-builder.key_value.masked_key_pattern` default when the schema is built instead of in
  `make()`. Before this a config change after `make()` was ignored. `->maskedKeyPattern()` still wins. The docblock of
  `maskedKeyPattern()` names the right config key.

## 1.27.2 - 2026-12-07
* A field with the same condition as its `Section`, `Step` or `Repeater`, or a field whose condition chain repeats the
  condition of an enclosing section, got the same `exclude_unless:...` rule twice in `getRules()`. Each exclusion now
  appears once, in the order it was first added. Rules without duplicates are unchanged.

## 1.27.1 - 2026-12-07
* Rendering a field no longer stores its defaults on the field. Before this a second `toSchema()` kept the values of the
  first render: the `Select`, `Number`, `Time`, `Submit`, `DeleteButton` and confirm `Button` labels stayed in the first
  locale, and a touch `Date` or a `Time` made `required()` after a render still sent `clearable: true`. Values set by the
  developer still win, and a single render sends the same schema as before.
* New protected hooks `BaseField::schemaAttributes()`, `Button::schemaConfirmTitle()` and `Button::schemaConfirmMessage()`
  build the rendered values. A subclass with a method of the same name must rename it. `Submit::getLabel()` and
  `DeleteButton::getLabel()` stay `null` after a render when no label was set: the default only goes to the schema.

## 1.27.0 - 2026-12-05
* `Date::minDateFrom('starts_at')` and `Date::maxDateFrom('deadline_at')` send `minDateFrom` and `maxDateFrom`, so the
  renderer limits the calendar to the days on or after (or on or before) the current value of another field. Next to a
  fixed `minDate()` or `maxDate()` the stricter bound wins, and an empty or unreadable other field falls back to the fixed
  bound or to no limit. Inside a repeater the name points to a field in the same row. An empty name throws an
  `InvalidArgumentException`.
* `->validateBounds()` checks a bound from another field on the server on its calendar day, the same as the renderer:
  the day of the other field's value stays valid at any time. The `date-min` and `date-max` messages name the stricter
  bound. Without `validateBounds()` the bound stays in the browser, so keep an `after:` or `after_or_equal:` rule for it.

## 1.26.11 - 2026-12-04
* `Wysiwyg::editor()` loads the options of the chosen editor from `form-builder.wysiwyg.editors`. Before this
  `->editor('trix')` kept the options of the default editor, so a Trix field got the Quill toolbar. An editor without
  an entry in the config sends no `options`, the same as a default editor without one. Options set with `->options()`
  win in either order.

## 1.26.10 - 2026-12-04
* `Money::minValue()` and `Money::maxValue()` keep the amount in major units and convert it to minor units when the rule
  and the schema are built. Before this the amount was converted with the decimals known at call time, so
  `->maxValue(5)->currency('JPY')` allowed 500 yen instead of 5.
* `Money::minValue()` and `Money::maxValue()` round a bound between two minor units inwards: up for the minimum, down
  for the maximum. Before this `->maxValue(5.5)->currency('JPY')` allowed 6 yen.
* `MoneyBounds` checks every amount the `integer` rule accepts. Before this an amount with surrounding whitespace, a
  plus sign, a whole float or `true` (`' 100001'`, `'+100001'`, `100001.0`) skipped the bounds check and passed
  validation.
* `MoneyBounds::format()` falls back to the plain formatting when `NumberFormatter` refuses the locale (for example `xx`
  or a locale that is too long) or can not format the amount. Before this the `ValueError` or `IntlException` broke
  validation with a server error.

## 1.26.9 - 2026-12-04
* `Select::optionsFor()` reads the value of an option row the same way as a disabled option: the `optionValue` key, then
  `value`, then the key of a keyed list. Before this the dependent option rule only read the `optionValue` key, so rows
  that carry their value under `value` were refused for every choice. Keyed rows without either key now send their key
  as the `optionValue` key in grouped and dependent options, so the frontend can select them.
* `Radio::normalize()` keeps the value of an individual radio with `->value(false)`. Before this the `false` value was
  dropped from the grouped option.
* `Radio::normalize()` marks an individual radio as disabled only when its `disabled` value is truthy. Before this a
  schema with `'disabled' => false` gave a disabled option.

## 1.26.8 - 2026-12-04
* `->validateBounds()` on a `DateTime` with the `browser` timezone (`->timezone(Date::BROWSER_TIMEZONE)` or
  `dates.timezone` set to `browser`) no longer throws `InvalidTimeZoneException` on a bound with a time. Since 1.26.7
  the field's timezone reached `DateBounds`, which can not read `browser`. Such a bound compares in the application
  timezone again, as before 1.26.7.

## 1.26.7 - 2026-12-04
* `DateBounds` rejects a value it cannot read as a date with Laravel's `validation.date` message. Before this a value
  such as `foo` or `tomorrow` passed the min and max check, and a `Date` field has no `date` rule of its own, so it got
  through with `->validateBounds()`. A readable value is a `Y-m-d` date, optionally followed by a space or `T`, an
  `H:i` time, seconds with a fraction and a `Z` or `+02:00` offset. A value that is no string, such as a number or a
  nested list, fails the same way. `null` and an empty string still pass, also as the start or end of a range.
* `DateBounds` compares moments only for values in that shape, so relative text such as `2026-10-12 +1 day` no longer
  reaches `Carbon::parse()`. A bound keeps working as before when it starts with a `Y-m-d` date: its time counts only
  when it has that shape, otherwise the bound compares on its date.
* `->validateBounds()` on a `DateTime` with a `timezone()` (or `dates.timezone` in the config) compares a bound with a
  time in the field's timezone instead of the application timezone. The rule runs on the submitted value, before it
  moves to the application timezone, so `minDate('2026-10-12 09:00')` means 09:00 on the field's wall clock and
  `2026-10-12T09:00:00+02:00` passes in `Europe/Amsterdam`. Without a field timezone nothing changes.
* Calling `min()` or `max()` on a `Time` field again replaces its `after_or_equal:` or `before_or_equal:` rule in place
  instead of adding a second one, so the last bound wins and the order of the rules stays the same.

## 1.26.6 - 2026-12-04
* The `recaptcha` rule is implicit, as the validator extension and as `RecaptchaRule` (`$implicit = true`). A form with a
  `Recaptcha` field now fails when `g-recaptcha-response` is missing or empty, with the `validation-failed` message.
  Before this Laravel skipped the rule for a missing or empty value, so a request without a token passed without any
  check. With `recaptcha.enabled` off a missing token still passes.
* The `recaptcha` validator extension reports the message `RecaptchaRule::failureMessage()` returns, translated when
  the form is validated. A missing secret key now shows `not-configured` instead of `validation-failed`, and the message
  follows the locale of the request instead of the locale the application booted in. A `validation.recaptcha` line or a
  custom message for the attribute still wins.
* `deleteUrl()` on a `Button`, `DeleteButton` or `Submit` goes through the same check as a radio `href`: only a
  relative URL or an `http`, `https`, `mailto` or `tel` URL ends up in the schema. Any other URL, such as `javascript:`
  or `data:`, also with whitespace inside the scheme, is left out, so the button gets no `deleteUrl` key.
* `FormBuilder::recaptchaJs()` URL-encodes the site key in the `render=` parameter of the script tag
  (`rawurlencode`), so a site key cannot break out of the `src` attribute. A normal site key is unchanged.
* `RecaptchaRule` fails closed on an answer from Google it cannot read: JSON that is no object (a string, number,
  `null` or list), a body that is no JSON, a `success` that is not the boolean `true` (such as the string `"false"`), or
  a `score` that is no number. A JSON string used to throw a `TypeError`, which gave a 500 instead of a validation
  error. A token that is no string, such as an array, or only whitespace now fails with `validation-failed` without a
  request to Google.
* The `Recaptcha` field and `RecaptchaRule` read the default action and score from one place,
  `RecaptchaRule::defaultAction()` and `RecaptchaRule::defaultScore()`. The schema and rules stay the same.

## 1.26.5 - 2026-12-04
* `accept()` on a `Files` field, or on a `File` with `multiple()`, puts its `mimetypes:` rule on each file
  (`photos.*`) instead of on the list (`photos`). On the list the rule always failed, because a list is no file. On
  `Files` it comes after the `fileRules()`, and the field's own `rules` in the schema no longer hold it. A single
  `File` keeps the rule on the field. A second `accept()` replaces the rule of the first instead of adding one.
* A `File` or `Files` field with rules but without `required` or `nullable` gets `nullable` in front of its rules, as
  `Money` and `Tags` do. `File::make('photo')->accept('image/png')` now gives `['nullable', 'mimetypes:image/png']`.
  An empty optional file passes whether it arrives as `''` or as `null`. A repeater row sends `null` for an empty
  file, and `ConvertEmptyStringsToNull` turns `''` into `null`, so before this an optional file with `accept()` failed
  as "must be a file". A field without rules keeps no rules, and a `required()` field stays required.
* A `Repeater` sub-field without rules gets an empty rule list (`'rows.*.note' => []`), as a field of the form does,
  instead of no key. Laravel keeps only keys with a rule in the validated data, so such a sub-field was silently
  dropped from each validated row when a sibling had rules. `nestedRules()` and `getRules()` now list it.
* The fields of a `Section` inside a `Repeater` get their rules (`rows.*.email`), with conditions that read the same
  row (`exclude_unless:rows.*.channel,phone`). The repeater skipped the section, so its fields were not validated and
  dropped from the validated rows. The form, a `Section` and a `Repeater` now build their rules with one pass,
  `FieldTree::rules()`, so a repeater no longer skips a sub-field without a name or one that submits no value
  before asking it for rules. Such a field still adds no rule of its own.
* `Repeater::normalizeValue()` normalizes each row with the `normalizeValue()` of its sub-fields, so `validate()`
  returns rows with the same values as fields of the form: a `Date` or `DateTime` with a `timezone()` in the
  application timezone, `Money` as an integer or `null`. Before this the rows came back as submitted. Preparing a row
  for validation, and now normalizing it, also reaches the fields of a `Section` in the row, as the form does through
  `FieldTree::valueFields()`.
* `Repeater::min()` and `max()` add `min:N` and `max:N` after the repeater's own rules, so the server checks the number
  of rows as well: `Repeater::make('rows')->min(1)->max(3)` gives `['array', 'min:1', 'max:3']` in `getRules()` and in
  the schema `rules`. Before this they only told the renderer. Setting them again replaces the earlier value.
* `getAttributes()` names the sub-fields of a `Repeater` row too, sections and nested repeaters in the row included.
  With `labelsAsAttributes()` a sub-field `name` labelled "Name" in repeater `rows` adds `'rows.*.name' => 'Name'`,
  so an error reads "The Name field is required." instead of "The rows.0.name field is required.". The attributes a
  sub-field adds by itself get the row prefix as well, with or without `labelsAsAttributes()`: `Tags` adds
  `'rows.*.labels.*'`, `Translatable` adds `'rows.*.title.en'`. A row key follows the key of its repeater, and
  `Repeater::getFields()` returns the sub-fields.
* `File` and `Files` share one check for a current file url and one way to name a file after its url. The output does
  not change.

## 1.26.4 - 2026-12-03
* `Radio::isSafeHref()` drops control characters and spaces around a link and tabs and newlines inside it before
  it checks the scheme, as a browser does. `"java\tscript:alert(1)"` and a link that starts with a form feed counted as
  safe, so a radio link or option `href` from data could run JavaScript.
* `File::current()` and the `url` of a current file on `Files` go through the same check. A `javascript:`, `vbscript:` or
  `data:` url other than `data:image/` is left out, so the renderer shows no link that runs a script. A `File` drops
  the current file, a `Files` entry keeps its name without the url.
* `SafeHref::isSafe()` and `SafeHref::isSafeFileUrl()` hold the check. `Radio::isSafeHref()` stays and uses it.

## 1.26.3 - 2026-12-03
* `rules()` returns its rules as a list again. After a rule was given twice, `getRules()` had gaps in its keys,
  such as `[0 => 'numeric', 2 => 'nullable']`.

## 1.26.2 - 2026-12-03
* `Number::minValue()`, `maxValue()` and `unsigned()` add `nullable` and `numeric` in front of their `min`/`max` rule.
  Without `numeric`, Laravel measured the length of the text, so `maxValue(150)` accepted 200. An empty optional
  field still passes, and a `required()` field still needs a value.

## 1.26.1 - 2026-12-02
* `getRules()` and the `rules` in a field's schema put the presence rules (`required`, every conditional `required_*` rule, `filled`,
  `nullable` and `sometimes`) in front of a field's other rules, after `bail` and `exclude_*`. The other rules keep the
  order they were added in. `->required()->rules(['string'])` gave `['string', 'required']`, so an empty required field
  reported the `string` message instead of "is required". Code that asserts the exact rule order sees the new order.

## 1.26.0 - 2026-11-30
* `->icon('archive')` on a `Button`, `Submit` or `DeleteButton` sends `icon`, the name of an icon the renderer
  resolves. `buttons.submit_icon` in `config/form-builder.php` gives every `Submit` that icon. A submit button's own
  `->icon()` wins, and `->icon(null)` drops it for that button. The default, `null`, sends nothing new.
* `SCHEMA_VERSION` is now `1.20`.

## 1.25.0 - 2026-11-23
* `dates.marked_dates_route` in `config/form-builder.php` sends that route's URL as `markedDatesUrl` for every `Date`
  and `DateTime` field. A field's own `->markedDatesUrl()` wins, and `->markedDatesUrl(null)` turns it off for that
  field. The URL is relative to the host and resolved when the schema is built. A route name that does not exist, or a
  route that needs parameters, throws an `InvalidArgumentException`. The default, `null`, sends nothing new.

## 1.24.0 - 2026-11-23
* `Date::make()->weekNumbers()` sends `weekNumbers: true`, so a renderer shows the ISO 8601 week number in front of every
  calendar row. `dates.week_numbers` in `config/form-builder.php` turns them on for every `Date` and `DateTime` field,
  and `dates.week_starts_on` (`0` or `1`) sets `weekStartsOn` for every field without its own `->weekStartsOn()`. The
  field wins over the config. The defaults, `false` and `null`, send nothing new.
* `Date::make()->markedDatesUrl('/calendar/marked')` sends `markedDatesUrl`, a URL a renderer fetches marked days from:
  a JSON list of `{from: 'Y-m-d', to: 'Y-m-d'|null, variant?, label?}`. `->markedDates([...])` sends a fixed list in the
  same shape as `markedDates`, from `Y-m-d` strings, date objects or `['from' => ..., 'to' => ..., 'variant' => ...,
  'label' => ...]` arrays. Marked days stay selectable.

## 1.23.0 - 2026-11-17
* Fields get `->when()` and `->unless()` from Laravel's `Conditionable`, so a setter can depend on a condition without
  breaking the chain: `->when($hasPassword, fn (Password $field) => $field->help('The stored password is kept.'))`.

## 1.22.0 - 2026-11-16
* `FormConfig::errorBag('newsletter')` sends `errorBag`, so a renderer can scope the errors of the form to that bag.
  `FormConfig::validate()` and `AbstractForm::validate()` put the validation errors in that bag, so two forms with the
  same field names on one page keep their errors apart. An empty name or `null` sends no bag. Without a bag nothing
  changes.
* A `FormRequest` with `UsesForm` puts its validation errors in the error bag of its form, and so does a request made
  by `make:form-request`, through the new static `AbstractForm::errorBag()`. Requests generated before keep the
  default bag until they get the `failedValidation()` of the new stub. A form without a bag leaves the `$errorBag` of
  the request as it is.
* `SCHEMA_VERSION` is now `1.19`.

## 1.21.0 - 2026-11-16
* `dates.display_format` in `config/form-builder.php` sets the `format` of every `Date` and `DateTime` field, also with
  `range()`, that has no `->format()` of its own. `->format()` on a field wins. `null`, the default, sends no format as
  before.
* `->disabled()` and `->readonly()` send `true` instead of the strings `'disabled'` and `'readonly'`, like a disabled
  option does. Renderers that cast the value to a boolean, such as `laravel-vue-form-builder`, behave the same.

## 1.20.0 - 2026-11-16
* `->if('action', 'rebook')` takes a field name and a value, or a list of values, next to the existing
  `->if('expression')`. The schema carries `when: {field, values}` and an equivalent `condition` expression for older
  renderers. `FormConfig::getRules()`, `validate()` and `UsesForm` put `exclude_unless:action,rebook` in front of the
  field's rules and its nested rules, so Laravel skips the field and leaves it out of the validated data while the
  condition does not hold. Values compare as text, `true` as `true` or `1`, `false` as `false` or `0`, `null` as
  `null`, and a value with a comma is quoted. On a `Section` or `Step` the rule covers every field inside it. Inside a
  `Repeater` the other field is read from the same row (`exclude_unless:barrels.*.kind,full`), also in a nested
  repeater. A field that depends on a field hidden by its own condition or by that of its section is hidden too: the
  schema lists the chain under `when.also` and the rules get one `exclude_unless` per condition, within the form or
  within one repeater row. A circle of conditions stops where it closes, and a name that two fields share is not
  followed. A later `->if()` replaces an earlier one, in either form. `BaseField::validationRules()` gives the rules a
  field adds to a form, and `Section::nestedRules()` and `Repeater::nestedRules()` take the scope of the row.
* `Button::labelExpression()` and `Button::disabledIf()` send `labelExpression` and `disabledIf`: an expression in the
  language of `->if()` for the label and for the disabled state, also on `Submit` and `DeleteButton`.
* `Button::emit('make-rows')` sends `emit`, so a renderer can report the click as a named event. An empty name throws
  an `InvalidArgumentException`, and so do `Submit::emit()`, `DeleteButton::emit()` and serializing a `Button` with
  both `->emit()` and `->deleteUrl()`.
* `SCHEMA_VERSION` is now `1.18`.

## 1.19.0 - 2026-11-16
* A `Select` option given as an array with `'disabled' => true` is sent as disabled. Rows take `value` and `label`, as a
  `Radio` does, or the field's `optionValue` and `optionLabel`; a map takes an array as its value. The field adds a
  `DisabledOption` rule that refuses a disabled value, for a multiple select every value, from `->options()` and
  `->optionGroups()`. With `->optionsFor()` the `DependentOption` rule refuses a value that is disabled in the list of
  the submitted other value. A stored value that has become disabled therefore fails validation.
* `Select::separator()` gives an option row (`['separator' => true, 'disabled' => true]`) that a renderer shows as a
  divider line. It has no value.
* `Checkboxes::columns(['lot' => 'Lot', ...])` sends `optionColumns: [{key, label}]`, so a renderer shows the options
  as rows of a table with those columns, read from the keys of each option row. `->selectAll()` sends
  `selectAll: true` for "Select all" and "Select none" buttons.
* `Text::charset('0-9')` sends `charset` and adds a `Charset` rule that checks the value against `/^[0-9]*$/u` and fails
  with the `validation.regex` message. An empty value passes. A class that is no valid regular expression throws an
  `InvalidArgumentException`.
* `Text::uppercase()` sends `uppercase: true`, and `FormConfig::validate()` upper-cases the value before it validates,
  also inside a repeater.
* `Text::suggestions([...])` sends `suggestions`, each value once as a string, for a `<datalist>`.
* `Textarea::rows(4)` sends `rows`, at least `1`.
* New `Display` field (type `display`): a read-only value with a label and help, from `->content()` or computed in the
  renderer from `->expression()`, in the language of `->if()`. It is never validated: `getRules()` and `validate()`
  skip it, in sections and repeaters too, and rules added to it are ignored. `BaseField::submitsValue()` tells whether
  a field carries a value; it is `false` for `Display` only.
* `SCHEMA_VERSION` is now `1.17`.

## 1.18.0 - 2026-11-16
* `Repeater::table()` sends `table: true`, so a renderer shows the rows as a table with the labels once in a header.
  laravel-vue-form-builder 1.23 renders it; an older renderer shows the rows as before.
* `->columnWidth('8rem')` on any field sends `columnWidth`, the width of its column in a repeater table. It takes a
  number with `px`, `rem`, `em`, `ch` or `%` and throws an `InvalidArgumentException` for anything else.
* `FormConfig::columns()` and `Section::columns()` take `1` to `6` and `12`. `7` to `11` become `6` and more than `12`
  becomes `12`; before, everything above `4` became `4`. `->columnSpan()` takes up to `12`. `Section::MAX_COLUMNS` is
  now `12`, and `Section::normalizeColumns()` rounds a count to a supported one. laravel-vue-form-builder 1.23 renders
  the new counts; an older renderer shows `4` columns for them.
* `SCHEMA_VERSION` is now `1.16`.

## 1.17.0 - 2026-11-16
* Serializing a form throws an `InvalidArgumentException` for a field named after a property or method of Inertia's
  `useForm()`, such as `data`, `errors`, `reset`, `submit`, `get`, `post`, `delete`, `processing`, `transform`,
  `query`, `only`, `validate`, `touch` or `setErrors`. The renderer keeps every value on that object, so such a field
  showed and sent the property instead of its value. The same holds for a remove flag with such a name. The full list
  is `FormConfig::RESERVED_FIELD_NAMES`. Dotted names (`data.street`) and sub-fields of a repeater are not affected.
  Rename the field, for example `q` instead of `query`.

## 1.16.0 - 2026-11-13
* Every field whose rules contain `required` sends `markRequired: true`, so a renderer can put an asterisk after its
  label. A `Rule::requiredIf()` counts only when its condition is a plain `true`; a closure, `required_if`,
  `required_with` and the like are not marked. Radio and checkbox groups are marked like any field, sections and steps
  are not, a `Translatable` is marked when one of its locales is required. `->markRequired()` marks a field anyway,
  `->markRequired(false)` never. `config('form-builder.required_indicator')` (default `true`) switches the derived
  marking off app-wide; `->markRequired()` still applies then. laravel-vue-form-builder 1.21 renders the asterisk.
* The theme takes a `required` key for the classes of the asterisk.
* `->helpText($text)` and `->help($text, html: false)` send the help as plain text in `helpText`, next to an escaped
  `help` for older renderers. laravel-vue-form-builder 1.21 renders `helpText` as text and keeps its line breaks.
  `->help()` keeps sending HTML as before.
* `FormConfig::stepParam('step')` sends `stepParam`, the query parameter a wizard keeps its current step in.
  laravel-vue-form-builder 1.21 writes the step there and reads it back on load.
* The `UsesForm` trait gives a `FormRequest` its `rules()` and `attributes()` from one built form. Implement
  `protected function form(): FormConfig` (for example `return BookingForm::make();`) and drop the two methods that
  called `BookingForm::rules()` and `BookingForm::attributes()`. A request that adds rules overrides `rules()` and
  starts from `$this->builtForm()->getRules()`.
* `SCHEMA_VERSION` is now `1.15`.

## 1.15.0 - 2026-11-07
* `Select::optionCode(string $column = 'code')` shows a code column in front of each option label, for example
  `8010   Rent to individuals`. Option rows given to `options()`, `optionGroups()` or `optionsFor()` carry the code under
  that key; rows without one get an empty cell. The schema sends `optionCode` with the key; rows pass through
  unchanged. Without `optionCode()` nothing changes, also for rows that happen to have a `code` key.
  laravel-vue-form-builder 1.20 renders the column, searches on it and shows the code in the closed field; an older
  renderer ignores it.
* `Select::selected($value, $label, $code)` takes the code of the stored value of a `searchUrl` select as a third
  argument and sends it as `selected.code`.
* `SCHEMA_VERSION` is now `1.14`.

## 1.14.0 - 2026-11-07
* `Files::fileRules(...)` validates every uploaded file: the rules become `<name>.*` next to the field's own rules,
  for example `->rules(['required', 'array', 'max:10'])->fileRules(['file', 'max:20480'])`. Errors arrive as
  `<name>.0`, `<name>.1` and so on; laravel-vue-form-builder 1.19 shows them under the field.
* A `Select` with options given as a map (`[12 => 'Anna', 3 => 'Bram']`) also sends `optionOrder`, the keys as strings
  in the order given. A browser sorts numeric object keys, so the renderer showed such options sorted by id;
  laravel-vue-form-builder 1.19 follows `optionOrder`. `options` itself is unchanged.
* `Select::optionGroups(['Costs' => [7 => 'Rent'], 'Income' => $rows])` groups the options. Each group is a map or a
  list of rows, as `options()` takes. The schema sends one flat `options` list of rows, each carrying its `group`; a map
  becomes rows under the field's `optionValue` and `optionLabel` keys (`id` and `name` unless set), with string values.
  laravel-vue-form-builder 1.19 shows the groups under a heading; an older renderer shows one flat list. Any option
  row, also from `options()` or a `searchUrl` response, may carry a `group`.
* `Select::optionsFor(string $field, array $optionsPerValue)` makes the options depend on another field, for example
  `->optionsFor('direction', ['expense' => $expensePosts, 'income' => $incomePosts])`. The schema sends
  `dependentOptions: {field, options}` with each list as rows (a map becomes rows as in `optionGroups()`), and no
  `options`. The renderer shows the options of the current value of that field and clears a choice that is no longer
  listed. Inside a `Repeater` the field is read from the same row. A boolean value of that field (a checkbox or toggle)
  matches the keys `1` and `0`. The field gets a `DependentOption` rule
  (`TranquilTools\FormBuilder\Rules\DependentOption`) that only accepts a value listed for the submitted value of that
  field, also for a multiple select. Combined with `->searchUrl()` it throws a `LogicException`. Needs
  laravel-vue-form-builder 1.19; an older renderer shows an empty select.
* `SCHEMA_VERSION` is now `1.13`.

## 1.13.0 - 2026-11-06
* `->wrapperClass(string)` sets the classes of the field's wrapper (label, control, help and error) and replaces the
  theme's `wrapper`, as `->class()` always did. `->class()` stays as its older name and works exactly as before; both
  still send `className`, so an older renderer keeps showing the wrapper class.
* `->inputClass(string)` sends `inputClassName`, classes for the element itself: the input, textarea, select or date
  trigger, checkbox, switch, radio or button. Needs laravel-vue-form-builder 1.18; an older renderer ignores it.
* `SCHEMA_VERSION` is now `1.12`.

## 1.12.0 - 2026-11-06
* `->attributes()` throws an `InvalidArgumentException` for keys starting with `@`, `:`, `v-on:` or `v-bind:`, such as
  `['@click' => 'preview()']`. The schema is JSON, so such a key reached the browser as a plain HTML attribute and
  broke the page. The message points to `fieldOverrides` in Vue, for example
  `:field-overrides="{ preview: { onClick: () => preview() } }"`, which laravel-vue-form-builder 1.17 puts on the
  button or input itself.

## 1.11.1 - 2026-11-06
* `fill()` now fills dot-notated fields such as `Select::make('database_credentials.driver')` from nested data: an
  array-cast JSON column on a model or a nested array. The schema `defaults` carry the flat key
  (`'database_credentials.driver' => 'mysql'`) next to the nested value, so the renderer shows the stored value when a
  form is opened to edit. A literal dotted key in the data wins, a missing nested value adds nothing, hidden model
  attributes stay out, and on a GET form the query string still wins. Fields inside a `Section` or `Step` count too.

## 1.11.0 - 2026-11-03
* `Radio::tiles(bool $tiles = true)` sends `tiles`, so the renderer shows each option as a large selectable card with
  its `description` as a second line, instead of a small radio button. A group built from separate radios keeps it.
  Needs laravel-vue-form-builder 1.16; an older renderer shows plain radios.
* `SCHEMA_VERSION` is now `1.11`.

## 1.10.0 - 2026-11-03
* Add a `Step` field (`TranquilTools\FormBuilder\Fields\Step`, type `step`), a `Section` that a renderer shows as one
  step of a multi-step form. Its fields' rules and attributes count for the form like those of a section.
* `FormConfig::validateSteps(bool $validate = true)` sends `validateSteps`, so the renderer validates each step on the
  server with a Precognition request before it moves on. The route needs the `HandlePrecognitiveRequests` middleware
  and the action a form request.
* `Date::touchPicker(bool $touch = true)` sends `touch` for a large, phone-friendly picker with separate date and time
  buttons. `->minuteStep(int)` (1 to 60) and `->hours(int $from, int $to)` (0 to 23) set the minute and hour buttons.
  A touch picker sends `clearable` (true unless the field is `required`). `Date::clearable()` overrides it.
* `SCHEMA_VERSION` is now `1.10`. Steps need laravel-vue-form-builder 1.14; an older renderer shows a `step` as an
  unknown field type.

## 1.9.0 - 2026-10-26
* `Select::clearable(bool $clearable = true)` sends `clearable`, so the renderer shows a cross that empties a single
  select again, without a `fieldOverrides` entry in Vue. A clearable select gets the translated `clearLabel`
  ("Clear field" / "Veld leegmaken") unless one is set. Any laravel-vue-form-builder from 1.3.0 renders it; 1.13.2
  puts the cross inside the field. The schema version stays `1.9`.

## 1.8.0 - 2026-10-24
* `Select::searchUrl(string $url)` lets the renderer search the options on the server: it fetches `GET {url}?q=`
  while the user types and expects `[{value, label}]`. A select with a search url never sends its `options`, so the
  full list stays on the server. `->minSearchLength(int)` (at least `1`) sets how many characters start a search.
  `->selected($value, $label)` sends the stored value as `selected: {value, label}`, so an edit form shows its label
  without a search; without a label the value is shown. The field adds no rule of its own: validate the value with an
  `exists`-style rule. Combined with `->multiple()` it throws a `LogicException`.
* `SCHEMA_VERSION` is now `1.9`. The new keys need laravel-vue-form-builder with `searchUrl` support; an older
  renderer shows a select with a search url as an empty dropdown.

## 1.7.1 - 2026-10-14
* `rules()` accepts rule objects next to strings and arrays, so `Text::make('to')->rules('required', new SomeRule)`
  no longer throws a `TypeError`.
* The form schema only sends string rules to the browser; rule objects stay on the server.

## 1.7.0 - 2026-10-13
* Add a `Tags` field (`TranquilTools\FormBuilder\Fields\Tags`, type `tags`) whose value is a list of strings. It is
  `nullable|array` unless `->required()`, and every entry gets a `string` rule (`<name>.*`). `->emails()` adds
  `email:rfc` per entry, `->suggestions(string $url)` lets the renderer fetch `GET {url}?q=` for `[{value, label}]`, and
  `->max(int)` limits the number of entries with a `max:` rule. `normalizeValue()` also takes a comma, semicolon or
  newline separated string, trims entries and drops blanks and duplicates. Entries are named after the label in
  validation messages.
* Fields can prepare a value before validation with the new `BaseField::prepareForValidation()` hook (unchanged value by
  default). `FormConfig::validate()` merges the prepared values into the request first, which is how a `Tags` field
  accepts a comma separated string. Existing fields do not use it, so nothing changes for them.
* `Files::current()` takes a list of current files (`key`, `name`, optional `size` and `url`), sent as `currentFiles`.
  With `->removable()` the remove flag becomes a list of keys: `nullable|array`, with `<flag>.*` validated `in:` the
  listed keys. The new `removedKeys(?Request): array` returns the posted keys that are listed; `removalRequested()` is
  `true` when there is at least one. `File::current($url, $name)` and its boolean flag are unchanged, also on `Files`.
* `Wysiwyg::profile(string)` picks a list of editor-agnostic features from the new `wysiwyg.profiles` config key, sent
  as `profile` and `features`. It replaces the editor options from the config; options set with `->options()` are kept
  and win in the renderer. The `email` profile (`bold`, `italic`, `underline`, `link`, `list`, `blockquote`) also works
  with a published config that has no `profiles` key yet. An unknown profile throws an `InvalidArgumentException`.
* `Repeater::nestedRules()` now also takes the nested rules of its fields, prefixed with `<name>.*.`, and
  `Repeater::prepareForValidation()` prepares every row, so a `Tags` field inside a repeater validates each entry and
  accepts a comma separated string. Fields with no nested rules validate as before.
* `FormConfig::validate()` prepares a field with a dotted name (`contact.to`) inside the nested input instead of adding
  a literal `contact.to` key.
* `SCHEMA_VERSION` is now `1.8`. The new keys need laravel-vue-form-builder 1.10.0 or newer; an older renderer shows its
  "Unknown field type" notice for `tags`, shows no list of current files and ignores profiles.

## 1.6.0 - 2026-10-12
* `Date` takes `->validateBounds()` to validate `->minDate()` and `->maxDate()` on the server with the new
  `Rules\DateBounds` rule ("The :attribute must be on or after :date." / "on or before", English and Dutch). The new
  `dates.validate_bounds` config key (default `false`) turns it on for every date field; `->validateBounds(false)` opts
  one out. A `Y-m-d` bound compares the calendar date at the start of the value, also for a field with a time; a
  `Y-m-d H:i` bound on a field with a time compares the moment, reading a value without offset and the bound in the
  application timezone. For a range the start and the end are checked. Bounds that do not start with a date are not
  validated. Off by default, so existing forms validate as before.
* Fields can be named by their label in validation messages ("The Arrival field is required."): per form with
  `FormConfig::labelsAsAttributes()`, or for every form with the new `validation.label_attributes` config key (default
  `false`). The labels come back from `getAttributes()`, `AbstractForm::attributes()` and `validate()`; a field's own
  attribute names (translatable) and attributes passed to `validate()` win. A separate radio with a `value()` is
  skipped. Every field has `getLabel()` and a `validationLabel()` hook.
* `FormConfig::columns(int)` (1 to 4) sets the column count of the whole form; the schema carries it as `columns`
  only when set.
* `Translatable::localeLabels()` now takes precedence over `translatable.locale_names`, the package translations and
  `intl` for the validation attribute names. Before, it came after all of them and hardly ever applied; a field that
  sets both `localeLabels()` and relies on another name now shows its own label.
* `SCHEMA_VERSION` is now `1.7`. The new `columns` key needs laravel-vue-form-builder 1.9.0 or newer; an older renderer
  ignores it.

## 1.5.1 - 2026-10-12
* Fix a regression from 1.5.0: `AbstractForm` was marked `@phpstan-consistent-constructor`, so PHPStan reported
  `parameter.notOptional` on every form in an application whose constructor takes required arguments, although
  `make()`, `rules()` and `attributes()` forward those arguments as before. The marker is gone and the package ignores
  `new.static` on that one line instead, so applications need no ignore for their forms. Behaviour is unchanged.
* PHPStan in CI now also analyses `tests/Fixtures`, which holds a form with required constructor arguments, so this
  cannot come back unnoticed.

## 1.5.0 - 2026-10-12
* `Date` takes `->disabledWeekdays([0, 6])` (0 = Sunday … 6 = Saturday) and `->disabledDates([...])` with `Y-m-d`
  strings, date objects and `['from' => ..., 'to' => ...]` ranges (either end may be left out). The schema carries
  them as `disabledWeekdays` and `disabledDates`, and the field adds the new `Rules\AvailableDate` rule, so the server
  rejects a disabled date as well ("The :attribute cannot be on that date.", English and Dutch). It reads the calendar
  date at the start of the value, also with a time or an offset; for a range it checks the start and the end. Use
  `new AvailableDate($weekdays, $dates)` on its own in any validator.
* `Section` takes `->columns(int)` (1 to 4) to place its fields side by side, and every field takes `->columnSpan(int)`
  and `->columnSpanFull()`. A nested section without columns inherits those of the section around it.
* Radio options keep a `target`; `->link($href, $label, ?string $target)` takes one for a separate radio, and
  `->openLinksInNewTab()` gives every link of the field `_blank` (`Radio::NEW_TAB`) unless it has its own target. An
  unsafe link drops its target with it.
* Translatable fields name their locale inputs for validation messages: `title.en` becomes "Title (English)", or
  "Title (Engels)" in Dutch. `FormConfig::getAttributes()` and `AbstractForm::attributes()` return them,
  `FormConfig::validate()` passes them on (attributes passed to `validate()` win), and the `make:form-request` stub
  now returns them from `attributes()`. Locale names come from the new `translatable.locale_names` config key, the
  package translations (English and Dutch names for about twenty languages), the `intl` extension, or the upper-cased
  code. Every field has a `validationAttributes()` hook, empty by default.
* `Money` bounds validate with the new `Rules\MoneyBounds` rule instead of `min:`/`max:` in minor units, so the message
  names the amount in major units with its currency in the field locale: "The price must not be greater than
  €1,000.00." / "Prijs mag niet groter zijn dan € 1.000,00.". Formatting uses `intl` when installed and a built-in
  fallback otherwise. `getRules()` holds the rule object in place of the two strings.
* Fix the PHPStan errors: `AbstractForm` declares a consistent constructor for `new static`, and
  `FormMakeCommand::handle()` returns `?bool` like the command it extends. An existing class without `--force` still
  stops before asking for a request, now with exit code 0 like Laravel's own generators. CI now runs PHPStan.
* `SCHEMA_VERSION` is now `1.6`. The new keys need laravel-vue-form-builder 1.8.0 or newer; an older renderer ignores
  them and keeps working, while the server-side rules and messages work with any renderer.

## 1.4.0 - 2026-10-11
* Add a `Money` field (type `money`) for an amount stored as whole minor units (cents). `->currency('EUR')` (default
  from the new `money.currency` config key), `->locale()`, `->decimals()` (follows the currency: `JPY` 0, `KWD` 3,
  others 2), and `->minValue()`, `->maxValue()` and `->unsigned()` in major units that validate in minor units. It
  validates `integer`, is `nullable` unless required, and normalises to an `int` or `null`. `toMinorUnits()` and
  `toMajorUnits()` convert.
* Add a `Translatable` field (type `translatable`) holding one value per locale: `->locales([...])` (default from the
  new `translatable.locales` config key, else the app locale), `->localeLabels()`, `->defaultLocale()`,
  `->field(Textarea::class)` or an instance, `->stacked()`. `->required()` requires the default locale,
  `->requiredLocales([...])` exactly those, a required inner field every locale. Each locale is validated on its own
  key (`body.nl`) with the inner field's rules; normalising keeps exactly the configured locales.
* `Password` takes `->stored(bool)` to say a value is stored, and `->removable(bool, ?string $flag)` for a "remove the
  stored value" flag with `removalRequested()`, the same as `File`. Both now share the `HasRemoveFlag` trait.
* Add `->hideLabel()` on every field: the label is hidden visually but stays for screen readers.
* `FormConfig` takes `->resetOnSuccess()` (clear the inputs after a successful submit) and `->submitOnChange()`
  (submit on every change, for filter bars).
* A `GET` form fills its defaults from the query string of the request (query values win over `fill()`), so a filter
  form shows the filter the page was loaded with. `->fillFromQuery(bool)` turns this off, or on for other methods.
* Radio options keep a `description`, an `href` and a `linkLabel` (from a list of arrays, or keyed options with an
  array), and separate radios take `->description()` and `->link($href, $label)`. A link with a scheme other than
  `http`, `https`, `mailto` or `tel` is dropped.
* `SCHEMA_VERSION` is now `1.5`. The new types need laravel-vue-form-builder 1.7.0 or newer; an older renderer shows
  its "Unknown field type" notice for `money` and `translatable` and ignores the other additions.

## 1.3.0 - 2026-10-11
* `Date` and `DateTime` take `->timezone(?string)`: an IANA name, or `Date::BROWSER_TIMEZONE` for the user's own. A
  default for every field lives in the new `dates.timezone` config key (`null`, so nothing changes until set). A date
  field with a time then sends its timezone and the application timezone in the schema, and the renderer submits ISO
  8601 with an offset. `FormConfig::validate()` converts those values to the application timezone as `Y-m-d H:i:s`;
  `FormConfig::normalizeValues()` and `BaseField::normalizeValue()` do the same for a FormRequest.
* `File` takes `->current(?string $url, ?string $name = null)` to show the stored file, `->preview(bool)` for its
  thumbnail and `->removable(bool $removable = true, ?string $flag = null)` for a remove checkbox. The flag defaults to
  `remove_{name}`, gets a `nullable|boolean` rule and is read back with `->removalRequested($request)`.
* Add a `Section` layout element (type `section`) with `->title()`, `->description()` and `->fields([...])`. It holds no
  value; the rules of its fields are collected as if they were top-level fields.
* The schema carries the form `locale`, `app()->getLocale()` unless set with `->locale()`, so a renderer can pick its
  built-in texts.
* `SCHEMA_VERSION` is now `1.4`. Sections need laravel-vue-form-builder 1.6.0 or newer; an older renderer shows its
  "Unknown field type" notice in place of a section and the fields inside it.

## 1.2.0 - 2026-10-02
* Add a `Time` field (`TranquilTools\FormBuilder\Fields\Time`, type `time`) for a time of day as `HH:MM` (24h). It
  validates with `date_format:H:i` and is `nullable` unless `->required()`.
* `->step(int $minutes)` sets the interval of the suggested times (default 15, kept between 1 and 720). `->min('08:00')`
  and `->max('18:00')` limit the range and add `after_or_equal` / `before_or_equal` rules. The field is clearable
  unless required; `->clearable(bool)` overrides that.
* `SCHEMA_VERSION` is now `1.3`. The new type needs laravel-vue-form-builder 1.5.0 or newer to render; an older
  renderer shows its "Unknown field type" notice for it and keeps rendering every other field.

## 1.1.0 - 2026-10-01
* `Button`, `Submit` and `DeleteButton` accept an `HtmlString` as label, for an icon or markup on the button. The schema
  carries it as `labelHtml`; `label` keeps the plain text of it (or the default label when the HTML has no text), so a
  confirm dialog or a renderer without HTML support still has something to show.
* Add `->ariaLabel(string)` on buttons, for icon-only buttons that need an accessible name.
* `SCHEMA_VERSION` is now `1.2`. Both keys are additions a renderer may safely ignore.
* Code style: Pint now formats the whole package with the Laravel preset.

## 1.0.1 - 2026-08-14
* Add a `theme` config block — `wrapper`, `label`, `help` and `error` — carried in the schema, so any renderer inherits
  the same classes. A key left `null` or empty keeps the renderer's own default rather than blanking it.
* Add `->theme([...])` on every field, overriding the form-wide theme for that field only. Repeated calls merge.
* `SCHEMA_VERSION` is now `1.1`. This is an addition a renderer may safely ignore, so the major is unchanged and older
  renderers keep working.

## 1.0.0 - 2026-08-04

First release. This package is the PHP half of `laravel-vue-form-builder`, extracted so a renderer for another frontend
can reuse it. It carries the full git history of that code.

Released together with laravel-vue-form-builder 1.2.0, laravel-vue-table-builder 1.2.0 and laravel-vue-crud-builder
1.2.0.

**Nothing changes for applications.** The namespace `TranquilTools\FormBuilder\` is unchanged, and
`composer require tranquil-tools/laravel-vue-form-builder` pulls this package in transitively.

* Contains `src/`, `config/`, `resources/lang/` and `stubs/`. The Vue renderer keeps `resources/js` and the
  documentation.
* The config file is `config/form-builder.php`, renamed from `vue-form-builder.php`. A published
  `config/vue-form-builder.php` is still read and merged, with a deprecation warning when debug mode is on, so no
  application breaks on upgrade. Translations follow the same pattern: the namespace is `form-builder::`, with
  `vue-form-builder::` kept as an alias.
* Adds `FormConfig::SCHEMA_VERSION`, emitted as `schemaVersion` in every payload. A renderer that does not support the
  version refuses to render instead of silently dropping unknown field types.
