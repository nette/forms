<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\Forms;

use Nette;
use Nette\Utils\{Arrays, Html};
use Stringable;
use function count, is_array, is_scalar, is_string;


/**
 * Creates, validates and renders HTML forms. Submitted data are read through a submission source;
 * by default the form reads its own HTTP request (standalone usage), inside Nette Application
 * use Nette\Application\UI\Form, other sources are set via setSubmissionSource().
 *
 * @property-read list<string|Stringable> $errors
 * @property-read list<string|Stringable> $ownErrors
 * @property-read Html $elementPrototype
 * @property-deprecated FormRenderer $renderer
 * @property-deprecated string $action
 * @property-deprecated string $method
 */
class Form extends Container implements Nette\HtmlStringable
{
	/** validator */
	public const
		Equal = ':equal',
		IsIn = self::Equal,
		NotEqual = ':notEqual',
		IsNotIn = self::NotEqual,
		Filled = ':filled',
		Blank = ':blank',
		Required = self::Filled,
		Valid = ':valid',

		// button
		Submitted = ':submitted',

		// text
		MinLength = ':minLength',
		MaxLength = ':maxLength',
		Length = ':length',
		Email = ':email',
		URL = ':url',
		Pattern = ':pattern',
		PatternInsensitive = ':patternCaseInsensitive',
		Enum = ':enum',
		Integer = ':integer',
		Numeric = ':numeric',
		Float = ':float',
		Min = ':min',
		Max = ':max',
		Range = ':range',

		// multiselect
		Count = self::Length,

		// file upload
		MaxFileSize = ':fileSize',
		MimeType = ':mimeType',
		Image = ':image',
		MaxPostSize = ':maxPostSize';

	/** method */
	public const
		Get = 'get',
		Post = 'post';

	/** submitted data types */
	public const
		DataText = 1,
		DataLine = 2,
		DataFile = 3,
		DataArray = 8,
		DataList = 16;

	#[\Deprecated('use Form::Equal', since: '3.2')]
	public const EQUAL = self::Equal;

	#[\Deprecated('use Form::IsIn', since: '3.2')]
	public const IS_IN = self::IsIn;

	#[\Deprecated('use Form::NotEqual', since: '3.2')]
	public const NOT_EQUAL = self::NotEqual;

	#[\Deprecated('use Form::IsNotIn', since: '3.2')]
	public const IS_NOT_IN = self::IsNotIn;

	#[\Deprecated('use Form::Filled', since: '3.2')]
	public const FILLED = self::Filled;

	#[\Deprecated('use Form::Blank', since: '3.2')]
	public const BLANK = self::Blank;

	#[\Deprecated('use Form::Required', since: '3.2')]
	public const REQUIRED = self::Required;

	#[\Deprecated('use Form::Valid', since: '3.2')]
	public const VALID = self::Valid;

	#[\Deprecated('use Form::Submitted', since: '3.2')]
	public const SUBMITTED = self::Submitted;

	#[\Deprecated('use Form::MinLength', since: '3.2')]
	public const MIN_LENGTH = self::MinLength;

	#[\Deprecated('use Form::MaxLength', since: '3.2')]
	public const MAX_LENGTH = self::MaxLength;

	#[\Deprecated('use Form::Length', since: '3.2')]
	public const LENGTH = self::Length;

	#[\Deprecated('use Form::Email', since: '3.2')]
	public const EMAIL = self::Email;

	#[\Deprecated('use Form::Pattern', since: '3.2')]
	public const PATTERN = self::Pattern;

	#[\Deprecated('use Form::PatternInsensitive', since: '3.2')]
	public const PATTERN_ICASE = self::PatternInsensitive;

	#[\Deprecated('use Form::Integer', since: '3.2')]
	public const INTEGER = self::Integer;

	#[\Deprecated('use Form::Numeric', since: '3.2')]
	public const NUMERIC = self::Numeric;

	#[\Deprecated('use Form::Float', since: '3.2')]
	public const FLOAT = self::Float;

	#[\Deprecated('use Form::Min', since: '3.2')]
	public const MIN = self::Min;

	#[\Deprecated('use Form::Max', since: '3.2')]
	public const MAX = self::Max;

	#[\Deprecated('use Form::Range', since: '3.2')]
	public const RANGE = self::Range;

	#[\Deprecated('use Form::Count', since: '3.2')]
	public const COUNT = self::Count;

	#[\Deprecated('use Form::MaxFileSize', since: '3.2')]
	public const MAX_FILE_SIZE = self::MaxFileSize;

	#[\Deprecated('use Form::MimeType', since: '3.2')]
	public const MIME_TYPE = self::MimeType;

	#[\Deprecated('use Form::Image', since: '3.2')]
	public const IMAGE = self::Image;

	#[\Deprecated('use Form::MaxPostSize', since: '3.2')]
	public const MAX_POST_SIZE = self::MaxPostSize;

	#[\Deprecated('use Form::Get', since: '3.2')]
	public const GET = self::Get;

	#[\Deprecated('use Form::Post', since: '3.2')]
	public const POST = self::Post;

	#[\Deprecated('use Form::DataText', since: '3.2')]
	public const DATA_TEXT = self::DataText;

	#[\Deprecated('use Form::DataLine', since: '3.2')]
	public const DATA_LINE = self::DataLine;

	#[\Deprecated('use Form::DataFile', since: '3.2')]
	public const DATA_FILE = self::DataFile;

	#[\Deprecated('use Form::DataArray', since: '4.0')]
	public const DataKeys = self::DataArray;

	#[\Deprecated('use Form::DataArray', since: '3.2')]
	public const DATA_KEYS = self::DataArray;

	/**
	 * Occurs when the form is submitted and successfully validated
	 * @var array<callable(static, mixed[]|object): void | callable(mixed[]|object): void>
	 */
	public array $onSuccess = [];

	/** @var array<callable(static): void>  Occurs when the form is submitted and is not valid */
	public array $onError = [];

	/** @var array<callable(static): void>  Occurs when the form is submitted */
	public array $onSubmit = [];

	/** @var array<callable(static): void>  Occurs before the form is rendered */
	public array $onRender = [];

	private ?SubmissionSource $submissionSource = null;
	private bool $usesDefaultSource = false;
	private SubmitterControl|bool $submittedBy = false;

	/** @var mixed[] */
	private array $submittedData;
	private Html $element;
	private FormRenderer $renderer;
	private ?Nette\Localization\Translator $translator = null;

	/** @var ControlGroup[] */
	private array $groups = [];

	/** @var list<string|Stringable> */
	private array $errors = [];
	private bool $beforeRenderCalled = false;


	public function __construct(?string $name = null)
	{
		if ($name !== null) {
			$this->getElementPrototype()->id = 'frm-' . $name;
			$this->setParent(null, $name);
		}

		$this->monitor(self::class, function (): void {
			throw new Nette\InvalidStateException('Nested forms are forbidden.');
		});
	}


	public function getForm(bool $throw = true): static
	{
		return $this;
	}


	public function setAction(string|Stringable $url): static
	{
		$this->getElementPrototype()->action = $url;
		return $this;
	}


	public function getAction(): string
	{
		return (string) $this->getElementPrototype()->action;
	}


	public function setMethod(string $method): static
	{
		if (isset($this->submittedData)) {
			throw new Nette\InvalidStateException(__METHOD__ . '() must be called until the form is empty.');
		}

		$this->getElementPrototype()->method = strtolower($method);
		return $this;
	}


	public function getMethod(): string
	{
		return (string) $this->getElementPrototype()->method;
	}


	/**
	 * Checks if the request method is the given one.
	 */
	public function isMethod(string $method): bool
	{
		return strcasecmp((string) $this->getElementPrototype()->method, $method) === 0;
	}


	/**
	 * Sets a form-level HTML attribute.
	 */
	public function setHtmlAttribute(string $name, mixed $value = true): static
	{
		$this->getElementPrototype()->$name = $value;
		return $this;
	}


	#[\Deprecated('default protection is sufficient', since: '3.3')]
	public function addProtection(?string $errorMessage = null): void
	{
	}


	/**
	 * Creates a new control group and optionally sets it as current for subsequent addXxx() calls.
	 */
	public function addGroup(string|Stringable|null $caption = null, bool $setAsCurrent = true): ControlGroup
	{
		$group = new ControlGroup;
		$group->setOption('label', $caption);
		$group->setOption('visual', true);

		if ($setAsCurrent) {
			$this->setCurrentGroup($group);
		}

		return !is_scalar($caption) || isset($this->groups[$caption])
			? $this->groups[] = $group
			: $this->groups[$caption] = $group;
	}


	/**
	 * Removes a group and all its controls from the form.
	 */
	public function removeGroup(string|ControlGroup $name): void
	{
		if (is_string($name) && isset($this->groups[$name])) {
			$group = $this->groups[$name];

		} elseif ($name instanceof ControlGroup && in_array($name, $this->groups, true)) {
			$group = $name;
			$name = array_search($group, $this->groups, strict: true);

		} else {
			throw new Nette\InvalidArgumentException("Group not found in form '{$this->getName()}'");
		}

		foreach ($group->getControls() as $control) {
			$control->getParent()?->removeComponent($control);
		}

		unset($this->groups[$name]);
	}


	/**
	 * Returns all defined groups.
	 * @return ControlGroup[]
	 */
	public function getGroups(): array
	{
		return $this->groups;
	}


	/**
	 * Returns the specified group.
	 */
	public function getGroup(string|int $name): ?ControlGroup
	{
		return $this->groups[$name] ?? null;
	}


	/********************* translator ****************d*g**/


	public function setTranslator(?Nette\Localization\Translator $translator): static
	{
		$this->translator = $translator;
		return $this;
	}


	public function getTranslator(): ?Nette\Localization\Translator
	{
		return $this->translator;
	}


	/********************* submission ****************d*g**/


	/**
	 * Sets the source of submitted data and lets already attached controls load their values.
	 * The source can be set only once and before the default source materializes. Experimental.
	 */
	public function setSubmissionSource(SubmissionSource $source): static
	{
		if ($this->usesDefaultSource) {
			throw new Nette\InvalidStateException('The form already uses its default submission source, because a control was added or the form was queried. Call setSubmissionSource() right after the form is created.');
		} elseif ($this->submissionSource !== null) {
			throw new Nette\InvalidStateException('Submission source has already been set.');
		}

		$this->submissionSource = $source;
		// a form with nothing to load defers reading the data, so that e.g. setMethod() may still follow
		$tree = $this->getComponentTree();
		$hasData = array_filter($tree, fn($component) => $component instanceof Control || $component instanceof Repeater);
		if ($hasData && $this->isSubmitted()) {
			// repeaters first: they build the item containers, whose controls then load at attach;
			// loading may also detach surplus components, so membership is re-checked per component
			foreach ($tree as $component) {
				if ($component instanceof Repeater && $component->getForm(throw: false) === $this) {
					$component->loadHttpData();
				}
			}

			foreach ($tree as $component) {
				if (
					$component instanceof Control
					&& !$component->isDisabled()
					&& $component->getForm(throw: false) === $this
				) {
					$component->loadHttpData();
				}
			}
		}

		return $this;
	}


	/**
	 * Returns the source used when none was set explicitly. Form reads its own HTTP request;
	 * descendants anchored elsewhere (e.g. to a presenter) return null and set the source later. Experimental.
	 */
	protected function createDefaultSource(): ?SubmissionSource
	{
		return new Sources\HttpSource;
	}


	private function resolveSubmissionSource(): ?SubmissionSource
	{
		if ($this->submissionSource === null) {
			$this->submissionSource = $this->createDefaultSource();
			$this->usesDefaultSource = $this->submissionSource !== null;
		}

		return $this->submissionSource;
	}


	/**
	 * Tells whether the form is attached to a source of submitted data.
	 */
	public function isAnchored(): bool
	{
		return $this->resolveSubmissionSource() !== null;
	}


	/**
	 * Disables the same-origin (Sec-Fetch) CSRF check, allowing cross-origin form submissions.
	 */
	public function allowCrossOrigin(): void
	{
		$source = $this->resolveSubmissionSource();
		if (!$source instanceof Sources\HttpSource) {
			throw new Nette\InvalidStateException(__METHOD__ . '() requires the HttpSource submission source.');
		}

		$source->allowCrossOrigin();
	}


	/**
	 * Returns the submitter control if the form was submitted, or false.
	 */
	public function isSubmitted(): SubmitterControl|bool
	{
		$this->getSubmittedData();
		return $this->submittedBy;
	}


	/**
	 * Tells if the form was submitted and successfully validated.
	 */
	public function isSuccess(): bool
	{
		return $this->isSubmitted() && $this->isValid();
	}


	/**
	 * @internal
	 */
	public function setSubmittedBy(?SubmitterControl $by): static
	{
		$this->submittedBy = $by ?? false;
		return $this;
	}


	/**
	 * Returns the raw submitted HTTP data for the entire form. Individual values are
	 * unsanitized; controls sanitize them when reading via BaseControl::getSubmittedValue().
	 * @return mixed[]
	 */
	public function getSubmittedData(): array
	{
		if (!isset($this->submittedData)) {
			if (!$this->isAnchored()) {
				throw new Nette\InvalidStateException('Form has no source of submitted data yet, e.g. it is not yet attached to a presenter.');
			}

			$data = $this->receiveHttpData();
			$this->submittedData = (array) $data;
			$this->submittedBy = is_array($data);
		}

		return $this->submittedData;
	}


	/**
	 * Returns submitted HTTP data. Note: inside a Repeater it operates on the raw,
	 * not renumbered data; use BaseControl::getSubmittedValue() instead.
	 * @return ($htmlName is null ? mixed[] : string|string[]|Nette\Http\FileUpload|Nette\Http\FileUpload[]|null)
	 * @deprecated use getSubmittedData()
	 */
	#[\Deprecated('use getSubmittedData()', since: '4.0')]
	public function getHttpData(?int $type = null, ?string $htmlName = null): string|array|Nette\Http\FileUpload|null
	{
		return $htmlName === null
			? $this->getSubmittedData()
			: @Helpers::extractHttpData( // @ the deprecation is already reported above
				$this->getSubmittedData(),
				$htmlName,
				$type ?? throw new Nette\InvalidArgumentException('Parameter $type must be provided when $htmlName is specified.'),
			);
	}


	/**
	 * Fires onSuccess, onError, onSubmit and onClick events based on submission and validation state.
	 */
	public function fireEvents(): void
	{
		if (!$this->isSubmitted()) {
			return;

		} elseif (!$this->getErrors()) {
			$this->validate();
		}

		$handled = count($this->onSuccess) || count($this->onSubmit) || $this->submittedBy === true;

		if ($this->submittedBy instanceof Controls\SubmitButton) {
			$handled = $handled || count($this->submittedBy->onClick);
			if ($this->isValid()) {
				$this->invokeHandlers($this->submittedBy->onClick, $this->submittedBy);
			} else {
				Arrays::invoke($this->submittedBy->onInvalidClick, $this->submittedBy);
			}
		}

		if ($this->isValid()) {
			$this->invokeHandlers($this->onSuccess);
		}

		if (!$this->isValid()) {
			Arrays::invoke($this->onError, $this);
		}

		Arrays::invoke($this->onSubmit, $this);

		if (!$handled) {
			trigger_error("Form was submitted but there are no associated handlers (form '{$this->getName()}').", E_USER_WARNING);
		}
	}


	/** @param  iterable<callable>  $handlers */
	private function invokeHandlers(iterable $handlers, ?SubmitterControl $button = null): void
	{
		foreach ($handlers as $handler) {
			$handler(...$this->resolveHandlerArguments($handler, $button));

			if (!$this->isValid()) {
				return;
			}
		}
	}


	/**
	 * Clears the submission state and resets all control values to defaults.
	 */
	public function reset(): static
	{
		$this->setSubmittedBy(null);
		$this->setValues([], erase: true);
		foreach ($this->getComponentTree() as $component) {
			if ($component instanceof Repeater && $component->getForm(throw: false) === $this) {
				$component->reset();
			}
		}

		return $this;
	}


	/**
	 * Internal: returns submitted HTTP data or null when form was not submitted.
	 * By default delegates to the submission source; descendants may override it together with isAnchored().
	 * @return ?mixed[]
	 */
	protected function receiveHttpData(): ?array
	{
		if ($source = $this->resolveSubmissionSource()) {
			return $source->receiveData($this);
		}

		// reachable only when a descendant overrides isAnchored() without providing a data source
		throw new Nette\InvalidStateException(static::class . ' overrides isAnchored() and therefore must also override receiveHttpData() or set a submission source.');
	}


	/********************* validation ****************d*g**/


	/** @param  ?(Control|Container)[]  $controls */
	public function validate(?array $controls = null): void
	{
		$this->cleanErrors();
		if ($controls === null && $this->submittedBy instanceof SubmitterControl) {
			$controls = $this->submittedBy->getValidationScope();
		}

		$this->validateMaxPostSize();
		parent::validate($controls);
	}


	/** @internal */
	public function validateMaxPostSize(): void
	{
		if (!$this->submittedBy || !$this->isMethod('post') || empty($_SERVER['CONTENT_LENGTH'])) {
			return;
		}

		$maxSize = Helpers::iniGetSize('post_max_size');
		if ($maxSize > 0 && $maxSize < $_SERVER['CONTENT_LENGTH']) {
			$this->addError(MessageFormatter::formatStandalone(
				new Validation\Message(self::MaxPostSize, 'The uploaded data exceeds the limit of %limit bytes.', ['limit' => $maxSize]),
				$this->getTranslator(),
			), translate: false);
		}
	}


	/**
	 * Adds a form-level (not control-level) error message.
	 */
	public function addError(string|Stringable $message, bool $translate = true): void
	{
		if ($translate && $this->translator) {
			$message = $this->translator->translate($message);
		}

		$this->errors[] = $message;
	}


	/**
	 * Returns all validation errors (own form errors merged with control errors).
	 * @return list<string|Stringable>
	 */
	public function getErrors(): array
	{
		return array_values(array_unique([...$this->errors, ...parent::getErrors()]));
	}


	public function hasErrors(): bool
	{
		return (bool) $this->getErrors();
	}


	public function cleanErrors(): void
	{
		$this->errors = [];
	}


	/**
	 * Returns form-level errors only, excluding control errors.
	 * @return list<string|Stringable>
	 */
	public function getOwnErrors(): array
	{
		return array_values(array_unique($this->errors));
	}


	/********************* rendering ****************d*g**/


	/**
	 * Returns form's HTML element template.
	 */
	public function getElementPrototype(): Html
	{
		if (!isset($this->element)) {
			$this->element = Html::el('form');
			$this->element->action = ''; // RFC 1808 -> empty uri means 'this'
			$this->element->method = self::Post;
		}

		return $this->element;
	}


	public function setRenderer(?FormRenderer $renderer): static
	{
		$this->renderer = $renderer;
		return $this;
	}


	public function getRenderer(): FormRenderer
	{
		if (!isset($this->renderer)) {
			$this->renderer = new Rendering\DefaultFormRenderer;
		}

		return $this->renderer;
	}


	protected function beforeRender()
	{
	}


	/**
	 * Triggers beforeRender() and onRender events. Must be called before manual rendering (when not using render()).
	 */
	public function fireRenderEvents(): void
	{
		if (!$this->beforeRenderCalled) {
			$this->beforeRenderCalled = true;
			$this->resolveSubmissionSource()?->prepare($this);
			$this->beforeRender();
			Arrays::invoke($this->onRender, $this);
		}
	}


	public function render(mixed ...$args): void
	{
		$this->fireRenderEvents();
		echo $this->getRenderer()->render($this, ...$args);
	}


	public function __toString(): string
	{
		$this->fireRenderEvents();
		return $this->getRenderer()->render($this);
	}


	/**
	 * Returns current visibility states of all toggle targets across all controls.
	 * @return array<string, bool>
	 */
	public function getToggles(): array
	{
		$toggles = [];
		foreach ($this->getComponentTree() as $control) {
			if ($control instanceof Control) {
				$toggles = $control->getRules()->getToggleStates($toggles);
			}
		}

		return $toggles;
	}
}
