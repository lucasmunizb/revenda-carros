import { expect, test } from '@playwright/test';
import { PAINEL_URL, VITRINE_URL } from './urls';

test.describe('vitrine sem JavaScript (SSR)', () => {
  test.use({ javaScriptEnabled: false });

  test('a home renderiza o título do estoque no servidor', async ({ page }) => {
    await page.goto(VITRINE_URL + '/');
    await expect(page.getByRole('heading', { level: 1, name: 'Estoque' })).toBeVisible();
  });
});

test('o login do painel mostra o campo de e-mail', async ({ page }) => {
  await page.goto(PAINEL_URL + '/login');
  await expect(page.getByLabel('E-mail')).toBeVisible();
});
