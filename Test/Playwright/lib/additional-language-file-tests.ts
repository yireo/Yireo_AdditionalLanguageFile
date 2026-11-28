import {
    test,
    expect,
    ThemeSet,
    configureTheme,
    openTestPage,
    getMarker,
    getHeader,
    phrases,
    translations,
} from './additional-language-file';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineAdditionalLanguageFileTests(themes: ThemeSet) {
    test.describe('with the test theme', function () {
        test.beforeEach(async function ({page}) {
            await configureTheme(page, themes.baseTheme);
            await configureTheme(page, themes.testTheme);
            await openTestPage(page);
        });

        test('overrides a phrase of the theme language file with the additional language file', async function ({page}) {
            await expect(getMarker(page, 'override')).toHaveText(translations.additional);
        });

        test('keeps a phrase of the theme language file that is not overridden', async function ({page}) {
            await expect(getMarker(page, 'theme')).toHaveText(translations.theme);
        });

        test('leaves a phrase untranslated that is in neither language file', async function ({page}) {
            await expect(getMarker(page, 'untranslated')).toHaveText(phrases.untranslated);
        });

        test('overrides a phrase of a core template', async function ({page}) {
            await expect(getHeader(page)).toContainText(translations.signIn);
        });
    });

    test.describe('with the base theme', function () {
        test.beforeEach(async function ({page}) {
            await configureTheme(page, themes.baseTheme);
            await openTestPage(page);
        });

        test('does not apply the additional language file of the test theme', async function ({page}) {
            await expect(getMarker(page, 'override')).toHaveText(phrases.override);
            await expect(getMarker(page, 'theme')).toHaveText(phrases.theme);
            await expect(getHeader(page)).not.toContainText(translations.signIn);
        });
    });
}
