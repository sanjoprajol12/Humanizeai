import { test, expect, type Page } from "@playwright/test";
test.use({ launchOptions: { executablePath: process.env.CHROME_PATH } });
async function studio(page: Page) {
  await page.goto(process.env.E2E_URL ?? "http://127.0.0.1:5197");
  await click(page, "Create account");
  await page.getByLabel("Name", { exact: true }).fill("Writer");
  await page
    .getByLabel("Email address")
    .fill("writer" + crypto.randomUUID() + "@example.org");
  await page.getByLabel("Password").fill("test-" + crypto.randomUUID());
  await click(page, "Create account");
  await click(page, "Training");
  await expect(page.getByText("Training studio")).toBeVisible();
}
function click(page: Page, name: string) {
  return page
    .getByRole("button", { name, exact: true })
    .click({ timeout: 10000 });
}
test("collect public article pairs for private review", async ({ page }) => {
  test.skip(!process.env.TEST_ARTICLES);
  test.setTimeout(300000);
  await studio(page);
  await click(page, "Auto Train");
  await expect(page.getByRole("status")).toContainText(/running|review/i, {
    timeout: 60000,
  });
  await expect(page.locator('a[href*="oldid="]').first()).toBeVisible({
    timeout: 200000,
  });
  await expect(page.getByText("Approve for training").first()).toBeVisible();
});
test("train and restore a private test candidate", async ({ page }) => {
  test.skip(!process.env.TEST_ADAPTER);
  test.setTimeout(300000);
  await studio(page);
  await click(page, "Add or import");
  await page
    .getByLabel("Import pairs")
    .setInputFiles({
      name: "test.csv",
      mimeType: "text/csv",
      buffer: Buffer.from(
        "source,original,preferred\nOne,The staff conducted an examination of the rooms.,The staff inspected the rooms.\nTwo,Due to the fact that it rained we stayed inside.,We stayed inside because it rained.\nThree,The conference will commence at noon.,The conference starts at noon.",
      ),
    });
  await page.getByRole("checkbox").check();
  await click(page, "Add for review");
  await page.getByLabel(/Start CPU training/).check();
  for (let i = 3; i > 0; i--) {
    const approve = page.getByText("Approve for training");
    await expect(approve).toHaveCount(i);
    await approve.first().click();
  }
  await expect(page.getByRole("status")).toContainText(/ready|failed/i, {
    timeout: 250000,
  });
  await click(page, "Use this candidate");
  await expect(page.getByText("Restore default writer")).toBeVisible();
  await click(page, "Restore default writer");
  await expect(page.getByText("Restore default writer")).toHaveCount(0);
});
test("queue library and book collection", async ({ page }) => {
  await studio(page);
  await click(page, "Find human writing");
  await expect(page.getByRole("status")).toContainText(
    /queued|running|review/i,
  );
  await page.context().clearCookies();
  await studio(page);
  const passage = (n: number) =>
    `In chapter ${n} the harbour filled with boats. The crews unloaded their cargo before dawn, and the traders carried it to the market square.`;
  // Larger than PHP's default 2 MB upload limit.
  const text = Array.from({ length: 20000 }, (_, n) => passage(n)).join("\n\n");
  const button = page.getByRole("button", { name: "Collect from file" });
  await page
    .getByLabel(/Book, article or news story/)
    .setInputFiles({
      name: "book.txt",
      mimeType: "text/plain",
      buffer: Buffer.from(text),
    });
  await expect(button).toBeDisabled();
  await page.getByLabel(/I wrote this/).check();
  await button.click();
  await expect(page.getByRole("status")).toContainText(
    /queued|running|review/i,
  );
});
