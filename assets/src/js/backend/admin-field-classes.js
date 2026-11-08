const initAdminFieldClasses = ($) =>
{
    if (!$('body').hasClass('daytidy-native-screen')) return

    const $forms = $('#addtag, #edittag, #poststuff')
    $forms.find('.form-field label').addClass(daytidy.admin_classes['fields-label'])
    $forms.find('.form-field > p').addClass(daytidy.admin_classes['description--sm-relaxed'])
    $forms.find('.form-field input:not([type="hidden"]):not([type="submit"]), .form-field select, .form-field textarea').addClass(daytidy.admin_classes.fields)
}

export default initAdminFieldClasses
