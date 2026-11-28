import {test, expect, Page, Locator} from '@playwright/test';

export type ThemeSet = {
    baseTheme: string,
    testTheme: string,
};

export const LUMA_THEMES: ThemeSet = {
    baseTheme: 'Magento/luma',
    testTheme: 'YireoTest/alf-luma',
};

export const HYVA_THEMES: ThemeSet = {
    baseTheme: 'Hyva/default-csp',
    testTheme: 'YireoTest/alf-hyva',
};

export const testPagePath = '/alf-test-page';

export const phrases = {
    override: 'ALF Overridden Phrase',
    theme: 'ALF Theme Phrase',
    untranslated: 'ALF Untranslated Phrase',
    signIn: 'Sign In',
};

export const translations = {
    additional: 'ALF additional value',
    theme: 'ALF theme value',
    signIn: 'ALF Sign In',
};

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openTestPage(page: Page) {
    const response = await page.goto(testPagePath, {waitUntil: 'load'});
    expect(response, 'Test page response').not.toBeNull();
    expect(response!.status(), 'Test page status (is Yireo_AdditionalLanguageFileTestFixture enabled?)').toBe(200);
}

export function getMarker(page: Page, name: 'override' | 'theme' | 'untranslated'): Locator {
    return page.locator(`[data-alf="${name}"]`);
}

/**
 * Not filtered on visibility: The Hyva customer menu is a dropdown, which is closed by default
 */
export function getHeader(page: Page): Locator {
    return page.locator('header').first();
}

export {test, expect};
