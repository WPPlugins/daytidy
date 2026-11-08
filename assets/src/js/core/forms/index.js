import DayTidy from '../daytidy'
import { controller, initControllers } from '../init-controllers'
import initSimpleForms from './ajax-form'
import initAutosuggest from './autosuggest'
import initCopyableCode from './copyable-code'
import initDateTimePickers from './date-time-pickers'
import initConditionalFields from './conditional-fields'
import initNumberSpinner from './number-spinner'
import initTaxonomyPool from './taxonomy-pool'
import initAgendaBuilder from './agenda-builder'
import initOptionBuilder from './option-builder'
import initFormBuilder from './form-builder'
import initFeeTaxBuilders from './fee-tax-builders'
import initPasswordToggle from './password-toggle'
import initSubTabs from './sub-tabs'

export function initFormControllers($, daytidy = new DayTidy(), context = {})
{
    initControllers($, [
        controller('simple-forms', ($) => initSimpleForms($, daytidy)),
        controller('autosuggest', ($) => initAutosuggest($, daytidy)),
        controller('copyable-code', initCopyableCode),
        controller('date-time-pickers', ($, context) => initDateTimePickers($, daytidy, context)),
        controller('conditional-fields', initConditionalFields),
        controller('number-spinner', initNumberSpinner),
        controller('taxonomy-pool', ($, context) => initTaxonomyPool($, daytidy, context)),
        controller('agenda-builder', initAgendaBuilder),
        controller('option-builder', initOptionBuilder),
        controller('form-builder', initFormBuilder),
        controller('fee-tax-builders', initFeeTaxBuilders),
        controller('password-toggle', initPasswordToggle),
        controller('sub-tabs', initSubTabs)
    ], context)
}

