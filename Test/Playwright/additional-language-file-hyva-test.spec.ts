import {test, HYVA_THEMES} from './lib/additional-language-file';
import {defineAdditionalLanguageFileTests} from './lib/additional-language-file-tests';

test.describe('Additional Language File (Hyva)', function () {
    defineAdditionalLanguageFileTests(HYVA_THEMES);
});
