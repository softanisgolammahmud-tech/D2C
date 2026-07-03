/**
 * Field descriptors drive the builder's auto-generated prop forms.
 * `key` supports dotted paths into the section props object
 * (e.g. "productBinding.productId").
 */

export interface SelectOption {
  value: string
  label: string
}

interface BaseFieldDef {
  key: string
  label: string
  help?: string
}

export interface TextFieldDef extends BaseFieldDef {
  input: 'text' | 'textarea' | 'url' | 'color'
}

export interface NumberFieldDef extends BaseFieldDef {
  input: 'number'
}

export interface BooleanFieldDef extends BaseFieldDef {
  input: 'boolean'
}

export interface SelectFieldDef extends BaseFieldDef {
  input: 'select'
  options: SelectOption[]
}

export interface StringListFieldDef extends BaseFieldDef {
  input: 'string-list'
  options?: SelectOption[]
}

export interface ListFieldDef extends BaseFieldDef {
  input: 'list'
  itemLabel: string
  itemFields: SimpleFieldDef[]
}

export type SimpleFieldDef =
  | TextFieldDef
  | NumberFieldDef
  | BooleanFieldDef
  | SelectFieldDef

export type FieldDef = SimpleFieldDef | StringListFieldDef | ListFieldDef
