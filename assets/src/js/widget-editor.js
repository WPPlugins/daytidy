const { registerBlockType } = window.wp.blocks
const { InspectorControls, useBlockProps } = window.wp.blockEditor
const { ComboboxControl, PanelBody, SelectControl, Spinner, TextControl, ToggleControl } = window.wp.components
const { createElement: el, Fragment, RawHTML, useEffect, useState } = window.wp.element
const { __ } = window.wp.i18n
const apiFetch = window.wp.apiFetch

function PostControl({ field, value, onChange })
{
    const [search, setSearch] = useState('')
    const [choices, setChoices] = useState([])
    const [failed, setFailed] = useState(false)

    useEffect(() =>
    {
        let active = true
        const timer = window.setTimeout(() =>
        {
            const query = new URLSearchParams({
                kind: field.control,
                search: search.slice(0, 100),
                selected: String(value || 0)
            })
            apiFetch({path: '/daytidy/v1/widget-choices?' + query.toString()}).then((items) =>
            {
                if (!active) return
                setChoices(items.map(({ value, label }) => ({ value: String(value), label })))
                setFailed(false)
            }).catch(() =>
            {
                if (active) setFailed(true)
            })
        }, 250)

        return () =>
        {
            active = false
            window.clearTimeout(timer)
        }
    }, [field.control, search, value])

    const defaultLabel = field.control === 'offering'
        ? __('Use the current offering', 'daytidy')
        : __('Select a saved view', 'daytidy')

    return el(ComboboxControl, {
        label: field.label,
        help: failed ? __('Choices could not be loaded.', 'daytidy') : defaultLabel,
        value: String(value || 0),
        options: [{ value: '0', label: defaultLabel }, ...choices],
        onFilterValueChange: setSearch,
        onChange: (next) => onChange(next ? Number(next) : 0)
    })
}

function control(name, field, attributes, setAttributes)
{
    const value = attributes[name] ?? field.default
    const onChange = (next) => setAttributes({ [name]: next })
    const props = { key: name, label: field.label, help: field.help, value, onChange }

    if (field.control) return el(PostControl, { ...props, field })
    if (field.enum)
    {
        const options = field.enum.map((option) => ({ value: String(option), label: field.options?.[option] ?? String(option) }))
        return el(SelectControl, { ...props, value: String(value), options,
            onChange: (next) => onChange(field.type === 'integer' ? Number(next) : next) })
    }
    if (field.type === 'boolean') return el(ToggleControl, { ...props, checked: value })
    if (field.type === 'integer')
        return el(TextControl, { ...props, type: 'number', onChange: (next) => onChange(Number(next)) })

    return el(TextControl, props)
}

function WidgetEdit({ widget, attributes, setAttributes, context })
{
    const blockProps = useBlockProps({ className: 'daytidy-widget' })
    const [preview, setPreview] = useState({ loading: true })
    const previewAttributes = JSON.stringify(Object.fromEntries(
        Object.keys(widget.attributes).map((name) => [name, attributes[name] ?? widget.attributes[name].default])
    ))
    const postId = context?.postId || 0
    const isSiteEditor = window.location.pathname.endsWith('/site-editor.php')
    const postType = isSiteEditor && context?.postType !== 'daytidy-offering' ? 'wp_template' : (context?.postType || '')

    useEffect(() =>
    {
        let active = true
        setPreview({ loading: true })
        const timer = window.setTimeout(() =>
        {
            apiFetch({
                path: '/daytidy/v1/widget-preview',
                method: 'POST',
                data: { widget: widget.id, attributes: JSON.parse(previewAttributes), postId, postType }
            }).then(({ html }) =>
            {
                if (active) setPreview({ html })
            }).catch(() =>
            {
                if (active) setPreview({ error: true })
            })
        }, 200)

        return () =>
        {
            active = false
            window.clearTimeout(timer)
        }
    }, [widget.id, previewAttributes, postId, postType])

    const fields = Object.entries(widget.attributes).filter(([, field]) => !field.native)
    const content = preview.loading ? el(Spinner)
        : preview.error ? el('p', { role: 'status' }, __('The widget preview could not be loaded.', 'daytidy'))
            : el(RawHTML, null, preview.html || '')

    return el(Fragment, null,
        fields.length ? el(InspectorControls, null, el(PanelBody, { title: __('DayTidy settings', 'daytidy') },
            fields.map(([name, field]) => control(name, field, attributes, setAttributes)))) : null,
        el('div', blockProps, content)
    )
}

const blockIcons = new Map([
    ['featured-image', 'format-image'],
    ['title', 'heading'],
    ['taxonomies', 'tag'],
    ['schedule', 'calendar-alt'],
    ['price', 'money-alt'],
    ['description', 'text-page'],
    ['offering-data', 'database'],
    ['agenda', 'clipboard'],
    ['upcoming-sessions', 'calendar'],
    ['locations', 'location-alt'],
    ['hosts', 'businessperson'],
    ['information-link', 'admin-links'],
    ['booking-form', 'forms'],
    ['pricing-options', 'list-view'],
    ['duration', 'clock'],
    ['resources', 'groups'],
    ['presenters', 'microphone'],
    ['sponsors', 'awards'],
    ['booking-button', 'button'],
    ['saved-view', 'grid-view'],
    ['customer-portal', 'admin-users']
])

for (const widget of window.daytidyWidgets || [])
{
    registerBlockType(widget.blockName, {
        apiVersion: 3,
        title: widget.label,
        category: 'daytidy',
        icon: blockIcons.get(widget.id) ?? 'block-default',
        attributes: widget.blockAttributes,
        supports: widget.supports,
        usesContext: widget.context === 'offering' ? ['postId', 'postType'] : [],
        edit: (props) => el(WidgetEdit, { ...props, widget }),
        save: () => null
    })
}
