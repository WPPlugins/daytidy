const quickEdit = window.inlineEditPost
const open = quickEdit.edit

quickEdit.edit = function (id)
{
    const postId = typeof id === 'object' ? this.getId(id) : id
    const result = open.call(this, id)
    const token = document.getElementById('inline_' + postId)?.querySelector('[data-daytidy-quick-edit-revision]')
    const row = document.getElementById('edit-' + postId)
    if (token && row)
    {
        const field = document.createElement('input')
        field.type = 'hidden'
        field.name = 'daytidy_configuration_revision'
        field.value = token.dataset.daytidyQuickEditRevision
        row.cells[0].appendChild(field)
    }

    return result
}
