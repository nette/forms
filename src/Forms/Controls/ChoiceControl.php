<?php declare(strict_types=1);

/**
 * This file is part of the Nette Framework (https://nette.org)
 * Copyright (c) 2004 David Grudl (https://davidgrudl.com)
 */

namespace Nette\Forms\Controls;

use Nette;
use function array_key_exists, is_array, is_scalar, sprintf;


/**
 * Choice control that allows single item selection.
 *
 * @property   mixed[] $items
 * @property   bool|array<bool> $disabled
 * @property-deprecated mixed $selectedItem
 */
abstract class ChoiceControl extends BaseControl
{
	private bool $checkDefaultValue = true;

	/** @var mixed[] */
	private array $items = [];


	/** @param ?mixed[]  $items */
	public function __construct(string|\Stringable|null $label = null, ?array $items = null)
	{
		parent::__construct($label);
		if ($items !== null) {
			$this->setItems($items);
		}
	}


	public function loadHttpData(): void
	{
		$value = $this->getHttpData(Nette\Forms\Form::DataText);
		$this->value = $value === null ? null : key([$value => null]);
	}


	/**
	 * Sets selected item (by key).
	 * @return static
	 * @internal
	 */
	public function setValue(mixed $value)
	{
		if ($value instanceof \BackedEnum) {
			$value = $value->value;
		} elseif ($value !== null && !is_scalar($value) && !$value instanceof \Stringable) {
			throw new Nette\InvalidArgumentException(sprintf(
				"Value must be scalar or null, %s given in field '%s'.",
				get_debug_type($value),
				$this->getName(),
			));
		}

		if ($this->checkDefaultValue && $value !== null && !array_key_exists((string) $value, $this->items)) {
			$set = Nette\Utils\Strings::truncate(
				implode(', ', array_map(fn($s) => var_export($s, return: true), array_keys($this->items))),
				70,
				'...',
			);
			throw new Nette\InvalidArgumentException("Value '$value' is out of allowed set [$set] in field '{$this->getName()}'.");
		}

		$this->value = $value === null ? null : key([(string) $value => null]);
		return $this;
	}


	/**
	 * Returns the selected key, or null if no valid item is selected or the selection is disabled.
	 * @return string|int|null
	 */
	public function getValue(): mixed
	{
		return $this->value !== null
			&& array_key_exists($this->value, $this->items)
			&& !isset($this->disabled[$this->value])
			? $this->value
			: null;
	}


	/**
	 * Returns the raw submitted key without validation against the available items.
	 */
	public function getRawValue(): string|int|null
	{
		return $this->value;
	}


	/**
	 * Is any item selected?
	 */
	public function isFilled(): bool
	{
		return $this->getValue() !== null;
	}


	/**
	 * Sets items from which to choose. When $useKeys is false, values are used as keys too.
	 * @param mixed[]  $items
	 * @return static
	 */
	public function setItems(array $items, bool $useKeys = true)
	{
		$this->items = $useKeys ? $items : array_combine($items, $items);
		return $this;
	}


	/**
	 * Returns items from which to choose.
	 * @return mixed[]
	 */
	public function getItems(): array
	{
		return $this->items;
	}


	/**
	 * Returns selected value.
	 */
	public function getSelectedItem(): mixed
	{
		$value = $this->getValue();
		return $value === null ? null : $this->items[$value];
	}


	/**
	 * Disables or enables control or items.
	 * @param bool|array<int|string>  $state
	 */
	public function setDisabled(bool|array $state = true): static
	{
		if (!is_array($state)) {
			return parent::setDisabled($state);
		}

		parent::setDisabled(false);
		$this->disabled = array_fill_keys($state, value: true);
		return $this;
	}


	/**
	 * Enables or disables validation that the set value exists in the items list.
	 */
	public function checkDefaultValue(bool $value = true): static
	{
		$this->checkDefaultValue = $value;
		return $this;
	}


	/**
	 * Returns the item label for the given key, or throws an exception if the key does not exist.
	 */
	protected function getItem(mixed &$key): mixed
	{
		$key = key([(string) $key => null]);
		return array_key_exists($key, $this->items)
			? $this->items[$key]
			: throw new Nette\InvalidArgumentException("Item '$key' does not exist in field '{$this->getName()}'.");
	}
}
