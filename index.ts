import { writeFile } from "fs/promises";
import "dotenv/config";
import { generateText } from "ai";
import { google } from "@ai-sdk/google";

// Ensure required env vars exist
const BASE_URL = process.env.WP_BASE_URL;
const WP_USERNAME = process.env.WP_USERNAME;
const WP_PASSWORD = process.env.WP_PASSWORD;

if (!BASE_URL) {
  throw new Error("Missing WP_BASE_URL in .env");
}

async function fetchJSON<T>(url: string, auth = false): Promise<T> {
  const headers: Record<string, string> = {};

  if (auth) {
    if (!WP_USERNAME || !WP_PASSWORD) {
      throw new Error(
        "Missing WP_USERNAME or WP_PASSWORD in .env for authenticated request"
      );
    }

    const token = Buffer.from(`${WP_USERNAME}:${WP_PASSWORD}`).toString(
      "base64"
    );
    headers["Authorization"] = `Basic ${token}`;
  }

  const res = await fetch(url, { headers });

  if (!res.ok) {
    throw new Error(`Failed to fetch ${url}: ${res.status}`);
  }

  const data = (await res.json()) as T;
  return data;
}

/**
 * NOTE:
 * WordPress does NOT expose plugins/themes via REST by default.
 * This expects a small helper plugin that exposes:
 *   /wp-json/docpilot/v1/system
 *
 * This endpoint requires authentication using
 * WordPress Application Passwords (Basic Auth).
 */
async function getSystemInfo() {
  try {
    return await fetchJSON<any>(`${BASE_URL}/wp-json/docpilot/v1/system`, true);
  } catch {
    return {
      theme: "Not available (helper plugin missing or auth failed)",
      plugins: [],
      wordpressVersion: "Unknown",
    };
  }
}

async function getWordPressData() {
  const [pages, posts, system, root] = await Promise.all([
    fetchJSON<any[]>(`${BASE_URL}/wp-json/wp/v2/pages?per_page=100`),
    fetchJSON<any[]>(`${BASE_URL}/wp-json/wp/v2/posts?per_page=100`),
    getSystemInfo(),
    fetchJSON<{ name?: string; description?: string }>(`${BASE_URL}/wp-json/`),
  ]);

  return {
    siteUrl: BASE_URL,
    siteName: root.name ?? "WordPress Site",
    siteDescription: root.description ?? "",

    theme: system.theme,
    plugins: system.plugins,
    wordpressVersion: system.wordpressVersion,

    pages: pages.map((p) => ({
      title: p.title?.rendered,
      slug: p.slug,
      link: p.link,
      status: p.status,
    })),

    posts: posts.map((p) => ({
      title: p.title?.rendered,
      slug: p.slug,
      link: p.link,
      date: p.date,
    })),
  };
}

async function generateDoc() {
  const data = await getWordPressData();

  const prompt = `
You are a senior technical writer creating a PROFESSIONAL, CLIENT‑READY WordPress handover document.

IMPORTANT RULES:
- Be specific to the provided site data.
- Use the site name ("siteName") prominently in the document (e.g., in the title and opening).
- Do NOT write generic explanations unless necessary.
- If information is missing, explicitly state: "Not configured on this site".
- Explain the PURPOSE of installed plugins and theme in simple client language.
- Write in clear, non‑technical tone suitable for business owners.
- Output clean Markdown only.

DOCUMENT STRUCTURE:

1. Executive Summary of the website (mention the site name by name)
2. Technical Stack Overview
   - WordPress version
   - Active theme and what it controls
   - Installed plugins grouped by purpose
3. Site Structure & Key Pages (based on actual pages list)
4. Blog Overview (based on actual posts)
5. Content Editing Guide tailored to THIS site
6. Operational Workflows (how client updates content, publishes posts, etc.)
7. Maintenance & Update Checklist specific to installed plugins/theme
8. Risk & Recovery Guide (what to do if site breaks)
9. Appendix with important URLs

SITE DATA:
${JSON.stringify(data, null, 2)}
`;

  const { text } = await generateText({
    model: google("gemini-2.5-flash"),
    prompt,
  });

  return text;
}

async function main() {
  console.log(
    "Fetching WordPress data (including theme & plugins) and generating professional handover document..."
  );

  const markdown = await generateDoc();

  const outputPath = "handover.md";
  await writeFile(outputPath, markdown, "utf-8");

  console.log(`✅ Professional handover document saved to ${outputPath}`);
}

main().catch((err) => {
  console.error("❌ Error:", err);
  process.exit(1);
});
