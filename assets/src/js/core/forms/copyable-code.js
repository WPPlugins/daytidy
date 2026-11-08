const fallbackCopyText = (text) =>
{
    return new Promise((resolve, reject) =>
    {
        const textarea = document.createElement('textarea')

        textarea.value = text
        textarea.setAttribute('readonly', 'readonly')
        textarea.style.position = 'fixed'
        textarea.style.top = '-9999px'
        textarea.style.left = '-9999px'

        document.body.appendChild(textarea)
        textarea.select()

        try
        {
            const copied = document.execCommand('copy')

            document.body.removeChild(textarea)
            if (copied) resolve()
            else reject(new Error('Copy failed'))
        }
        catch(error)
        {
            document.body.removeChild(textarea)
            reject(error)
        }
    })
}

const copyText = (text) =>
{
    if (navigator.clipboard && navigator.clipboard.writeText)
    {
        return navigator.clipboard.writeText(text).catch(() => fallbackCopyText(text))
    }

    return fallbackCopyText(text)
}

const copyableText = ($code) =>
{
    const $text = $code.find('.daytidy-copyable-code-text').first()

    if ($text.is('textarea, input')) return $text.val()

    return $text.text()
}

const markCodeCopied = ($code, $button) =>
{
    const copyLabel = $code.data('copy-label') || 'Copy to clipboard'
    const copiedLabel = $code.data('copied-label') || 'Copied'
    const timer = $code.data('copyTimer')

    if (timer) clearTimeout(timer)

    $button.addClass('daytidy-copyable-code-button-copied')
        .attr('aria-label', copiedLabel)
        .attr('title', copiedLabel)

    $code.data('copyTimer', setTimeout(() =>
    {
        $button.removeClass('daytidy-copyable-code-button-copied')
            .attr('aria-label', copyLabel)
            .attr('title', copyLabel)
    }, 1400))
}

export default function initCopyableCode($)
{
    $(document).off('click.daytidyCopyableCode', '.daytidy-copyable-code-button').on('click.daytidyCopyableCode', '.daytidy-copyable-code-button', function(e)
    {
        e.preventDefault()
        e.stopPropagation()

        const $button = $(this)
        const $code = $button.closest('.daytidy-copyable-code')
        const text = copyableText($code)

        if (!text) return

        copyText(text).then(() =>
        {
            markCodeCopied($code, $button)
        }).catch(() => {})
    })
}
