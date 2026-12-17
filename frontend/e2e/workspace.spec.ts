import { test, expect, type Page } from "@playwright/test";
test.use({ launchOptions: { executablePath: process.env.CHROME_PATH } });
test.beforeEach(async ({ page }) => {
  await page.goto("http://127.0.0.1:5197");
  await click(page, "Create account");
  await page.getByLabel("Name", { exact: true }).fill("Writer");
  await page
    .getByLabel("Email address")
    .fill("writer" + crypto.randomUUID() + "@example.org");
  await page.getByLabel("Password").fill("test-" + crypto.randomUUID());
  await click(page, "Create account");
  await expect(page.getByLabel("Original", { exact: true })).toBeVisible();
});
function click(page: Page, name: string) {
  return page
    .getByRole("button", { name, exact: true })
    .click({ timeout: 10000 });
}
test("register, save two drafts, reopen and sign out", async ({ page }) => {
  const original = page.getByLabel("Original", { exact: true });
  await original.fill("First line");
  await click(page, "Save draft");
  await expect(page.getByText("Draft saved")).toBeVisible();
  await original.fill("Second line");
  await click(page, "Save draft");
  await expect(page.locator("option", { hasText: "v2" })).toHaveCount(1);
  await page.reload();
  await click(page, "First line");
  await expect(original).toHaveValue("Second line");
  await page.setViewportSize({ width: 390, height: 844 });
  expect(
    await page.evaluate(() => document.documentElement.scrollWidth),
  ).toBeLessThanOrEqual(390);
  await click(page, "Sign out");
  await expect(page.getByText("Welcome back")).toBeVisible();
});
test("local CPU model saves a revision", async ({ page }) => {
  test.skip(!process.env.TEST_LOCAL_MODEL);
  test.setTimeout(140000);
  await expect(page.getByText(/Local AI/)).toBeVisible();
  await page
    .getByLabel("Original", { exact: true })
    .fill("The utilization of technology facilitates operational efficiency.");
  await click(page, "Refine writing");
  await expect(page.getByLabel("Refined", { exact: true })).not.toHaveValue(
    "",
    { timeout: 125000 },
  );
  await expect(page.getByText(/Revision saved/)).toBeVisible();
});
