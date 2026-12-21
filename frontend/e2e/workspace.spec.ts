import { test, expect, type Page } from "@playwright/test";
test.use({ launchOptions: { executablePath: process.env.CHROME_PATH } });
test.beforeEach(async ({ page }) => {
  await page.goto(process.env.E2E_URL ?? "http://127.0.0.1:5197");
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
test("saving a draft keeps edits to the refined text", async ({ page }) => {
  const original = page.getByLabel("Original", { exact: true });
  const refined = page.getByLabel("Refined", { exact: true });
  // Stand in for the model: store its output through the draft endpoint.
  await page.route("**/api/v1/text/process", (route) =>
    route.continue({
      url: route.request().url().replace("text/process", "documents"),
      postData: JSON.stringify({ text: "First line", output: "Model line" }),
    }),
  );
  await page.route("**/api/v1/auth/me", async (route) => {
    const response = await route.fetch();
    const json = { ...(await response.json()), configured: true };
    await route.fulfill({ response, json });
  });
  await page.reload();
  await original.fill("First line");
  await click(page, "Refine writing");
  await expect(refined).toHaveValue("Model line");
  await refined.fill("My edit");
  await click(page, "Save draft");
  await expect(page.getByText("Draft saved")).toBeVisible();
  await expect(refined).toHaveValue("My edit");
  await page.reload();
  await click(page, "First line");
  await expect(refined).toHaveValue("My edit");
  await click(page, "Save as draft");
  await expect(page.getByText("Draft saved")).toBeVisible();
  await expect(original).toHaveValue("My edit");
  await expect(refined).toHaveValue("");
});
test("the paragraph report switches versions one paragraph at a time", async ({
  page,
}) => {
  const paragraph = { separator: "", attempts: 1, reasons: [], warnings: [] };
  const report = [
    {
      ...paragraph,
      source: "Old one.",
      text: "New one.",
      separator: "\n\n",
      status: "rewritten",
      suggestion: null,
    },
    {
      ...paragraph,
      source: "It may rain.",
      text: "It may rain.",
      status: "kept",
      reasons: ["A word such as may was removed."],
      suggestion: "It will rain.",
    },
  ];
  const text = "Old one.\n\nIt may rain.";
  const output = "New one.\n\nIt may rain.";
  await page.route("**/api/v1/text/process", async (route) => {
    const response = await route.fetch({
      url: route.request().url().replace("text/process", "documents"),
      postData: JSON.stringify({ text, output }),
    });
    const { data } = await response.json();
    await route.fulfill({ response, json: { data: { ...data, report } } });
  });
  await page.route("**/api/v1/auth/me", async (route) => {
    const response = await route.fetch();
    const json = { ...(await response.json()), configured: true };
    await route.fulfill({ response, json });
  });
  await page.reload();
  await page.getByLabel("Original", { exact: true }).fill(text);
  await click(page, "Refine writing");
  const refined = page.getByLabel("Refined", { exact: true });
  await expect(refined).toHaveValue(output);
  await expect(page.getByText("A word such as may was removed.")).toBeVisible();
  await click(page, "Use my text for paragraph 1");
  await expect(refined).toHaveValue(text);
  await click(page, "Use AI version for paragraph 2");
  await expect(refined).toHaveValue("Old one.\n\nIt will rain.");
  await page.setViewportSize({ width: 390, height: 844 });
  expect(
    await page.evaluate(() => document.documentElement.scrollWidth),
  ).toBeLessThanOrEqual(390);
  await page.screenshot({ path: "test-results/report.png", fullPage: true });
  await click(page, "Save draft");
  await expect(page.getByText("Draft saved")).toBeVisible();
  await expect(refined).toHaveValue("Old one.\n\nIt will rain.");
});
test("checking changes the text only where accepted", async ({ page }) => {
  await page.route("**/api/v1/text/check", (route) =>
    route.fulfill({ json: { text: "She always says hello. They were late." } }),
  );
  await page.route("**/api/v1/auth/me", async (route) => {
    const response = await route.fetch();
    const json = { ...(await response.json()), configured: true };
    await route.fulfill({ response, json });
  });
  await page.reload();
  const original = page.getByLabel("Original", { exact: true });
  await original.fill("She always say hello. They was late.");
  await click(page, "Check my writing");
  await expect(page.getByText("Suggestions (2)")).toBeVisible();
  await expect(original).toHaveValue("She always say hello. They was late.");
  const accept = page.getByRole("button", { name: "Accept", exact: true });
  await accept.first().click();
  await expect(original).toHaveValue("She always says hello. They was late.");
  await page.getByRole("button", { name: "Ignore", exact: true }).click();
  await expect(page.getByText(/^Suggestions/)).toHaveCount(0);
  await expect(original).toHaveValue("She always says hello. They was late.");
  await click(page, "Check my writing");
  await expect(page.getByText("Suggestions (1)")).toBeVisible();
  await original.fill("Something else.");
  await expect(page.getByText(/^Suggestions/)).toHaveCount(0);
  await page.route("**/api/v1/text/check", (route) =>
    route.fulfill({ json: { text: "Something else.", unchecked: 2 } }),
  );
  await click(page, "Check my writing");
  await expect(page.getByText(/^2 of the paragraphs could not/)).toBeVisible();
});
test("the chosen model is sent and remembered", async ({ page }) => {
  await page.route("**/api/v1/auth/me", async (route) => {
    const response = await route.fetch();
    const models = [
      { id: "3b", name: "Large" },
      { id: "0.5b", name: "Small" },
    ];
    const json = {
      ...(await response.json()),
      configured: true,
      local: true,
      models,
      model: "3b",
    };
    await route.fulfill({ response, json });
  });
  let sent;
  await page.route("**/api/v1/text/check", (route) => {
    sent = route.request().postDataJSON().model;
    return route.fulfill({ json: { text: "Hello." } });
  });
  await page.reload();
  const model = page.getByLabel("Model", { exact: true });
  await expect(model).toHaveValue("3b");
  await model.selectOption("0.5b");
  await page.reload();
  await expect(model).toHaveValue("0.5b");
  await page.getByLabel("Original", { exact: true }).fill("Hello.");
  await click(page, "Check my writing");
  await expect(page.getByText(/No mistakes found/)).toBeVisible();
  expect(sent).toBe("0.5b");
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
