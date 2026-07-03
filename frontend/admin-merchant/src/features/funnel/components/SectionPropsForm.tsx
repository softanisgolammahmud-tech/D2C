import type {
  FieldDef,
  ListFieldDef,
  SimpleFieldDef,
  StringListFieldDef,
} from '@d2c/builder-schema'

/** Read a dotted path from a props object. */
export function getPath(obj: unknown, path: string): unknown {
  let current: unknown = obj
  for (const key of path.split('.')) {
    if (current === null || current === undefined || typeof current !== 'object') return undefined
    current = (current as Record<string, unknown>)[key]
  }
  return current
}

/** Immutably set a dotted path on a props object, creating intermediate objects. */
export function setPath(
  obj: Record<string, unknown>,
  path: string,
  value: unknown,
): Record<string, unknown> {
  const [head, ...rest] = path.split('.')
  if (!head) return obj
  if (rest.length === 0) {
    return { ...obj, [head]: value }
  }
  const child = obj[head]
  const childObj =
    child !== null && typeof child === 'object' ? (child as Record<string, unknown>) : {}
  return { ...obj, [head]: setPath(childObj, rest.join('.'), value) }
}

interface SectionPropsFormProps {
  fields: FieldDef[]
  props: Record<string, unknown>
  onChange: (next: Record<string, unknown>) => void
}

const inputClass =
  'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-500 focus:outline-none'

function SimpleInput({
  field,
  value,
  onChange,
}: {
  field: SimpleFieldDef
  value: unknown
  onChange: (value: unknown) => void
}) {
  switch (field.input) {
    case 'textarea':
      return (
        <textarea
          rows={3}
          className={inputClass}
          value={typeof value === 'string' ? value : ''}
          onChange={(e) => onChange(e.target.value)}
        />
      )
    case 'number':
      return (
        <input
          type="number"
          className={inputClass}
          value={typeof value === 'number' ? value : ''}
          onChange={(e) => onChange(e.target.value === '' ? undefined : Number(e.target.value))}
        />
      )
    case 'boolean':
      return (
        <input
          type="checkbox"
          className="h-4 w-4 accent-red-600"
          checked={Boolean(value)}
          onChange={(e) => onChange(e.target.checked)}
        />
      )
    case 'select':
      return (
        <select
          className={inputClass}
          value={typeof value === 'string' ? value : ''}
          onChange={(e) => onChange(e.target.value)}
        >
          {field.options.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      )
    case 'color':
      return (
        <input
          type="color"
          className="h-9 w-16 cursor-pointer rounded border border-slate-300"
          value={typeof value === 'string' && value ? value : '#111827'}
          onChange={(e) => onChange(e.target.value)}
        />
      )
    default:
      return (
        <input
          type="text"
          className={inputClass}
          value={typeof value === 'string' ? value : ''}
          onChange={(e) => onChange(e.target.value)}
        />
      )
  }
}

function StringListInput({
  field,
  value,
  onChange,
}: {
  field: StringListFieldDef
  value: unknown
  onChange: (value: string[]) => void
}) {
  const selected = Array.isArray(value) ? (value as string[]) : []

  if (field.options) {
    return (
      <div className="flex flex-wrap gap-2">
        {field.options.map((option) => {
          const active = selected.includes(option.value)
          return (
            <button
              key={option.value}
              type="button"
              onClick={() =>
                onChange(
                  active
                    ? selected.filter((v) => v !== option.value)
                    : [...selected, option.value],
                )
              }
              className={`rounded-full border px-3 py-1 text-xs font-medium ${
                active
                  ? 'border-red-500 bg-red-50 text-red-700'
                  : 'border-slate-300 text-slate-600 hover:border-slate-400'
              }`}
            >
              {option.label}
            </button>
          )
        })}
      </div>
    )
  }

  return (
    <input
      type="text"
      className={inputClass}
      value={selected.join(', ')}
      onChange={(e) =>
        onChange(
          e.target.value
            .split(',')
            .map((v) => v.trim())
            .filter(Boolean),
        )
      }
    />
  )
}

function ListInput({
  field,
  value,
  onChange,
}: {
  field: ListFieldDef
  value: unknown
  onChange: (value: Array<Record<string, unknown>>) => void
}) {
  const items = Array.isArray(value) ? (value as Array<Record<string, unknown>>) : []

  const updateItem = (index: number, key: string, itemValue: unknown) => {
    onChange(items.map((item, i) => (i === index ? { ...item, [key]: itemValue } : item)))
  }

  return (
    <div className="space-y-3">
      {items.map((item, index) => (
        <div key={index} className="rounded-lg border border-slate-200 bg-slate-50 p-3">
          <div className="mb-2 flex items-center justify-between">
            <p className="text-xs font-semibold text-slate-500">
              {field.itemLabel} {index + 1}
            </p>
            <button
              type="button"
              onClick={() => onChange(items.filter((_, i) => i !== index))}
              className="text-xs text-slate-400 hover:text-red-600"
            >
              Remove
            </button>
          </div>
          <div className="space-y-2">
            {field.itemFields.map((itemField) => (
              <div key={itemField.key}>
                <label className="mb-0.5 block text-xs text-slate-500">{itemField.label}</label>
                <SimpleInput
                  field={itemField}
                  value={item[itemField.key]}
                  onChange={(v) => updateItem(index, itemField.key, v)}
                />
              </div>
            ))}
          </div>
        </div>
      ))}
      <button
        type="button"
        onClick={() => onChange([...items, {}])}
        className="w-full rounded-lg border border-dashed border-slate-300 py-2 text-xs font-medium text-slate-500 hover:border-red-400 hover:text-red-600"
      >
        + Add {field.itemLabel.toLowerCase()}
      </button>
    </div>
  )
}

export default function SectionPropsForm({ fields, props, onChange }: SectionPropsFormProps) {
  const setProp = (path: string, value: unknown) => {
    let next = setPath(props, path, value)

    // Product binding UX: clearing the product id removes the binding,
    // setting it ensures a valid variantMode exists.
    if (path.startsWith('productBinding.')) {
      const binding = next['productBinding'] as Record<string, unknown> | null
      if (path === 'productBinding.productId' && (value === undefined || value === 0)) {
        next = { ...next, productBinding: null }
      } else if (binding && typeof binding === 'object' && !binding['variantMode']) {
        next = { ...next, productBinding: { variantMode: 'single', ...binding } }
      }
    }

    onChange(next)
  }

  return (
    <div className="space-y-4">
      {fields.map((field) => {
        const value = getPath(props, field.key)
        return (
          <div key={field.key}>
            <label className="mb-1 block text-sm font-medium text-slate-700">
              {field.label}
            </label>
            {field.input === 'list' ? (
              <ListInput field={field} value={value} onChange={(v) => setProp(field.key, v)} />
            ) : field.input === 'string-list' ? (
              <StringListInput
                field={field}
                value={value}
                onChange={(v) => setProp(field.key, v)}
              />
            ) : (
              <SimpleInput field={field} value={value} onChange={(v) => setProp(field.key, v)} />
            )}
            {field.help ? <p className="mt-1 text-xs text-slate-400">{field.help}</p> : null}
          </div>
        )
      })}
    </div>
  )
}
