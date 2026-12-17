// src/Resources/assets/src/grapes-types.ts
function e() {
	return {
		html: "",
		css: "",
		grapes: {}
	};
}
function t(e, t, n) {
	let r = e.getAttribute(t);
	if (!r) return n;
	try {
		return JSON.parse(r);
	} catch {
		return n;
	}
}
function n(t, n, r) {
	t.localeContent && typeof t.localeContent == "object" || (t.localeContent = {});
	for (let i of n) t.localeContent[i] || (i === r && (t.html || t.css || t.grapes && Object.keys(t.grapes).length) ? t.localeContent[i] = {
		html: t.html || "",
		css: t.css || "",
		grapes: t.grapes || {}
	} : t.localeContent[i] = e());
	return t;
}
// src/Resources/assets/src/logger.ts
function r() {
	try {
		return globalThis.NOWO_CONSOLE === "quiet" || typeof document < "u" && document.documentElement.dataset.nowoConsole === "quiet";
	} catch {
		return !1;
	}
}
var i = /* @__PURE__ */ new Set();
function a(e) {
	return Object.prototype.toString.call(e) === "[object Object]";
}
function o(e) {
	try {
		let t = globalThis;
		a(t.__nowoScriptBanners) || (t.__nowoScriptBanners = {});
		let n = t.__nowoScriptBanners;
		if (a(n)) return n[e] === !0 || (n[e] = !0, !1);
	} catch {}
	let t = i.has(e);
	return i.add(e), t;
}
var s = {
	script: "color:#0ea5e9;font-weight:bold",
	debug: "color:#6b7280",
	info: "color:#2563eb",
	warn: "color:#d97706",
	error: "color:#dc2626;font-weight:bold"
}, c = {
	script: "📦",
	debug: "🔍",
	info: "ℹ️",
	warn: "⚠️",
	error: "❌"
};
function l(e) {
	return e.map((e) => typeof e == "object" && e && !(e instanceof Error) ? JSON.stringify(e) : e);
}
function u(e, t = {}) {
	let n = `[${e}]`, { buildTime: i } = t, a = !1;
	return {
		scriptLoaded() {
			r() || o(e) || (i !== void 0 && i !== "" ? console.log(`%c${c.script} ${n} script loaded, build: %c${i}`, s.script, "color:#059669") : console.log(`%c${c.script} ${n} script loaded`, s.script));
		},
		setDebug(e) {
			a = e;
		},
		debug(...e) {
			a && (e.length > 0 ? console.debug(`%c${c.debug} ${n}`, s.debug, ...l(e)) : console.debug(`%c${c.debug} ${n}`, s.debug));
		},
		info(...e) {
			a && (e.length > 0 ? console.info(`%c${c.info} ${n}`, s.info, ...l(e)) : console.info(`%c${c.info} ${n}`, s.info));
		},
		warn(...e) {
			a && (e.length > 0 ? console.warn(`%c${c.warn} ${n}`, s.warn, ...l(e)) : console.warn(`%c${c.warn} ${n}`, s.warn));
		},
		error(...e) {
			a && (e.length > 0 ? console.error(`%c${c.error} ${n}`, s.error, ...l(e)) : console.error(`%c${c.error} ${n}`, s.error));
		}
	};
}
// src/Resources/assets/src/page-builder-canvas-module.ts
u("page-builder-kit/canvas", { buildTime: "2026-12-17 07:54 UTC" }).scriptLoaded();
var d = {
	blocks_basic: {
		pkg: "grapesjs-blocks-basic@1.0.2",
		opts: {
			flexGrid: !0,
			category: "Basic"
		}
	},
	forms: {
		pkg: "grapesjs-plugin-forms@2.0.6",
		opts: { category: "Forms" }
	},
	navbar: {
		pkg: "grapesjs-navbar@1.0.2",
		opts: {}
	},
	countdown: {
		pkg: "grapesjs-component-countdown@1.0.2",
		opts: {}
	},
	export: {
		pkg: "grapesjs-plugin-export@1.0.12",
		opts: {}
	},
	tabs: {
		pkg: "grapesjs-tabs@1.0.6",
		opts: { tabsBlock: { category: "Extra" } }
	},
	custom_code: {
		pkg: "grapesjs-custom-code@1.0.2",
		opts: {
			blockLabel: "Custom code",
			blockCustomCode: { category: "Extra" }
		}
	},
	touch: {
		pkg: "grapesjs-touch@0.1.1",
		opts: {}
	},
	parser_postcss: {
		pkg: "grapesjs-parser-postcss@1.0.3",
		opts: {}
	},
	tooltip: {
		pkg: "grapesjs-tooltip@0.1.8",
		opts: {}
	},
	style_bg: {
		pkg: "grapesjs-style-bg@2.0.2",
		opts: {}
	},
	typed: {
		pkg: "grapesjs-typed@2.0.1",
		opts: { block: { category: "Extra" } }
	},
	tui_image_editor: {
		pkg: "grapesjs-tui-image-editor@1.0.2",
		opts: { config: { includeUI: { initMenu: "filter" } } }
	},
	preset_webpage: {
		pkg: "grapesjs-preset-webpage@1.0.3",
		opts: {
			modalImportTitle: "Import HTML",
			modalImportLabel: "<div style=\"margin-bottom:10px;font-size:13px;\">Paste HTML/CSS and click Import</div>",
			modalImportContent: (e) => e.getHtml() + "<style>" + e.getCss() + "</style>",
			textBlocks: 1
		}
	}
};
/* v8 ignore next 4 -- native dynamic import of a remote ESM URL; tests inject an importer */
async function f(e) {
	let t = await import(
		/* @vite-ignore */
		e
);
	return t.default || t;
}
var p = /^[a-z0-9_]+$/;
async function m(e, t = f) {
	let n = (e.pluginCdnBase || "https://esm.sh").replace(/\/$/, ""), r = await t(`${n}/grapesjs@${e.cdnVersion || "0.22.9"}`), i = [], a = {}, o = e.plugins || {};
	for (let r of [
		"blocks_basic",
		"forms",
		"navbar",
		"countdown",
		"export",
		"tabs",
		"custom_code",
		"touch",
		"parser_postcss",
		"tooltip",
		"style_bg",
		"typed",
		"tui_image_editor",
		"preset_webpage"
	]) {
		if (!o[r] || r === "custom_code" && e.allowCustomCode === !1) continue;
		let s = d[r];
		if (s) try {
			let e = await t(`${n}/${s.pkg}`);
			i.push(e), a[e] = { ...s.opts }, r === "preset_webpage" && (a[e].modalImportContent = (e) => e.getHtml() + "<style>" + e.getCss() + "</style>");
		} catch (e) {
			console.warn("[PBK] Failed to load GrapesJS plugin", r, e);
		}
	}
	return {
		grapesjs: r,
		plugins: i,
		pluginsOpts: a
	};
}
function h(e, t, n) {
	e.textContent = t || "", n ? e.setAttribute("data-pbk-state", "error") : t ? e.setAttribute("data-pbk-state", "success") : e.removeAttribute("data-pbk-state");
}
function g(e, t, n) {
	let r = e.getAttribute("data-pbk-class-tab"), i = e.getAttribute("data-pbk-class-tab-active");
	t.forEach(function(e) {
		let t = e.getAttribute("data-pbk-locale-tab") === n;
		i !== null && r !== null && (e.className = t ? i : r), t ? e.setAttribute("aria-current", "page") : e.removeAttribute("aria-current");
	});
}
function _(e, t) {
	if (!p.test(t)) return !1;
	try {
		let n = e.getWrapper().find("[data-pbk-section=\"" + t + "\"]"), r = Array.isArray(n) ? n[0] : void 0;
		return r ? (e.select(r), e.Canvas && typeof e.Canvas.scrollTo == "function" && e.Canvas.scrollTo(r, {
			behavior: "smooth",
			block: "start"
		}), !0) : !1;
	} catch {
		return !1;
	}
}
function v(e = {}) {
	return y(e.importer ?? f, e);
}
async function y(r = f, i = {}) {
	let a = document.getElementById("page-builder-canvas");
	if (!a) return;
	let o = a, s = o.querySelector("[data-pbk-status]"), c = (e, t = !1) => {
		s && h(s, e, t);
	};
	c(o.getAttribute("data-pbk-label-loading") || "Loading GrapesJS…");
	let l = o.getAttribute("data-pbk-save-url"), u = o.getAttribute("data-pbk-publish-url"), d = o.getAttribute("data-pbk-unpublish-url"), p = o.getAttribute("data-pbk-label-draft") || "draft", v = o.getAttribute("data-pbk-label-published") || "published", y = o.getAttribute("data-pbk-csrf"), b = o.getAttribute("data-pbk-document-token") || "", x = o.getAttribute("data-pbk-default-locale") || "en", S = t(o, "data-pbk-grapes-config", {}), C = !!S.allowScripts, w = S.allowCustomCode !== !1, T = S.compoundExamples !== !1, E = S.a11yHelpers !== !1, D = S.twig && typeof S.twig == "object" ? S.twig : {}, O = t(o, "data-pbk-structure", {
		version: 2,
		engine: "grapesjs",
		html: "",
		css: "",
		grapes: {},
		localeContent: {}
	}), k = o.getAttribute("data-pbk-locale-layout") === "shared", A = o.getAttribute("data-pbk-focus-section") || "", j = k ? [] : Array.from(o.querySelectorAll("[data-pbk-locale-tab]")), M = j.map((e) => e.getAttribute("data-pbk-locale-tab")).filter((e) => typeof e == "string" && e !== "");
	M.length || (M = [x]), k || (O = n(O, M, x));
	let N = x, P, F, I;
	try {
		({grapesjs: P, plugins: F, pluginsOpts: I} = await (i.loadStack ? i.loadStack(S) : m(S, r)));
	} catch (e) {
		console.error(e), c("Failed to load GrapesJS: " + (e instanceof Error ? e.message : String(e)), !0);
		return;
	}
	let L = S.showDevices === !1 ? [] : [
		{
			name: "Desktop",
			width: ""
		},
		{
			name: "Tablet",
			width: "768px",
			widthMedia: "992px"
		},
		{
			name: "Mobile",
			width: "375px",
			widthMedia: "480px"
		}
	], R = P.init({
		container: "#gjs",
		height: S.height || "calc(100vh - 220px)",
		width: "auto",
		fromElement: !1,
		storageManager: !1,
		noticeOnUnload: !!S.noticeOnUnload,
		showDevices: S.showDevices !== !1,
		plugins: F,
		pluginsOpts: I,
		canvas: { styles: Array.isArray(S.canvasStyles) ? S.canvasStyles : [] },
		deviceManager: { devices: L },
		assetManager: {
			embedAsBase64: S.assetEmbedAsBase64 === !0,
			assets: Array.isArray(S.assets) ? S.assets : [],
			upload: S.uploadUrl || !1,
			uploadName: "files",
			multiUpload: !0,
			autoAdd: 1,
			credentials: "same-origin",
			headers: S.assetCsrf ? { "X-CSRF-TOKEN": S.assetCsrf } : {}
		},
		selectorManager: { componentFirst: !0 }
	});
	S.assetsLibraryUrl && fetch(S.assetsLibraryUrl, {
		credentials: "same-origin",
		headers: { Accept: "application/json" }
	}).then(function(e) {
		return e.ok ? e.json() : null;
	}).then(function(e) {
		var t = e && Array.isArray(e.data) ? e.data : [];
		if (t.length) try {
			R.AssetManager.add(t);
		} catch {}
	}).catch(function() {}), c("");
	function z(e, t = !1) {
		c(e, t);
	}
	function B() {
		return O.grapes && Object.keys(O.grapes).length || O.html ? {
			html: O.html || "",
			css: O.css || "",
			grapes: O.grapes || {}
		} : O.localeContent && O.localeContent[x] || e();
	}
	function V(t) {
		N = t;
		var n = k ? B() : O.localeContent[t] || e();
		try {
			R.stopCommand("core:component-outline");
		} catch {}
		n.grapes && Object.keys(n.grapes).length ? R.loadProjectData(n.grapes) : n.html ? (R.setComponents(n.html), R.setStyle(n.css || "")) : (R.setComponents(""), R.setStyle("")), g(o, j, t);
	}
	function H() {
		var e = R.getProjectData(), t = R.getHtml(), n = R.getCss();
		k ? O.localeContent = {} : O.localeContent[N] = {
			html: t,
			css: n,
			grapes: e
		}, (k || N === x) && (O.html = t, O.css = n, O.grapes = e), O.version = 2, O.engine = "grapesjs", O.sections = [];
	}
	function U() {
		var e = R.BlockManager, t = R.DomComponents;
		if (e.add("pbk-section", {
			label: "Section",
			category: "Layout",
			content: "<section class=\"pbk-section-block\" style=\"padding:2rem 1rem;\"><div class=\"pbk-container\" style=\"max-width:1100px;margin:0 auto;\"><h2>Section title</h2><p>Edit this content.</p></div></section>"
		}), e.add("pbk-heading", {
			label: "Heading",
			category: "Basic",
			content: {
				type: "text",
				tagName: "h2",
				content: "Heading"
			}
		}), e.add("pbk-text", {
			label: "Text",
			category: "Basic",
			content: {
				type: "text",
				tagName: "p",
				content: "Insert your text here"
			}
		}), e.add("pbk-image", {
			label: "Image",
			category: "Basic",
			content: { type: "image" }
		}), e.add("pbk-button", {
			label: "Button",
			category: "Basic",
			content: "<a href=\"#\" class=\"btn btn-primary\" style=\"display:inline-block;padding:.5rem 1rem;background:#0d6efd;color:#fff;text-decoration:none;border-radius:.25rem;\">Button</a>"
		}), e.add("pbk-spacer", {
			label: "Spacer",
			category: "Basic",
			content: "<div style=\"height:40px;\"></div>"
		}), e.add("pbk-container", {
			label: "Container",
			category: "Layout",
			content: "<div class=\"pbk-container\" style=\"max-width:1100px;margin:0 auto;padding:1rem;min-height:60px;border:1px dashed #ccc;\"></div>"
		}), T && (t.addType("pbk-compound-hero", { model: { defaults: {
			name: "Hero",
			tagName: "section",
			attributes: {
				class: "pbk-compound pbk-compound--hero",
				"data-pbk-compound": "hero"
			},
			traits: [{
				type: "text",
				name: "id",
				label: "ID"
			}, {
				type: "text",
				name: "class",
				label: "CSS class"
			}],
			style: {
				padding: "4rem 1.5rem",
				"background-color": "#0f172a",
				color: "#f8fafc",
				"text-align": "center"
			},
			components: [{
				tagName: "div",
				attributes: { class: "pbk-compound__inner" },
				style: {
					"max-width": "720px",
					margin: "0 auto"
				},
				components: [
					{
						type: "text",
						tagName: "p",
						attributes: { class: "pbk-compound__eyebrow" },
						style: {
							"text-transform": "uppercase",
							"letter-spacing": "0.08em",
							"font-size": "0.75rem",
							opacity: "0.8",
							"margin-bottom": "0.75rem"
						},
						content: "Product launch"
					},
					{
						type: "text",
						tagName: "h1",
						attributes: { class: "pbk-compound__title" },
						style: {
							"font-size": "2.5rem",
							"line-height": "1.15",
							"margin-bottom": "1rem"
						},
						content: "Build pages visually with GrapesJS"
					},
					{
						type: "text",
						tagName: "p",
						attributes: { class: "pbk-compound__lead" },
						style: {
							"font-size": "1.125rem",
							opacity: "0.9",
							"margin-bottom": "1.5rem"
						},
						content: "Drop this compound block, then edit every nested element independently."
					},
					{
						tagName: "div",
						attributes: { class: "pbk-compound__actions" },
						style: {
							display: "flex",
							gap: "0.75rem",
							"justify-content": "center",
							"flex-wrap": "wrap"
						},
						components: [{
							type: "link",
							attributes: {
								href: "#",
								class: "pbk-btn pbk-btn--primary"
							},
							style: {
								display: "inline-block",
								padding: "0.75rem 1.25rem",
								background: "#38bdf8",
								color: "#0f172a",
								"text-decoration": "none",
								"border-radius": "0.375rem",
								"font-weight": "600"
							},
							content: "Get started"
						}, {
							type: "link",
							attributes: {
								href: "#",
								class: "pbk-btn pbk-btn--ghost"
							},
							style: {
								display: "inline-block",
								padding: "0.75rem 1.25rem",
								border: "1px solid #94a3b8",
								color: "#f8fafc",
								"text-decoration": "none",
								"border-radius": "0.375rem"
							},
							content: "Learn more"
						}]
					}
				]
			}]
		} } }), t.addType("pbk-compound-feature-card", { model: { defaults: {
			name: "Feature card",
			tagName: "article",
			attributes: {
				class: "pbk-compound pbk-compound--feature-card",
				"data-pbk-compound": "feature-card"
			},
			traits: [{
				type: "text",
				name: "class",
				label: "CSS class"
			}],
			style: {
				padding: "1.5rem",
				border: "1px solid #e2e8f0",
				"border-radius": "0.75rem",
				background: "#ffffff",
				"box-shadow": "0 1px 2px rgba(15,23,42,0.06)"
			},
			components: [
				{
					type: "text",
					tagName: "div",
					attributes: {
						class: "pbk-compound__icon",
						"aria-hidden": "true"
					},
					style: {
						"font-size": "1.75rem",
						"margin-bottom": "0.75rem"
					},
					content: "✦"
				},
				{
					type: "text",
					tagName: "h3",
					attributes: { class: "pbk-compound__title" },
					style: {
						"font-size": "1.125rem",
						"margin-bottom": "0.5rem"
					},
					content: "Feature title"
				},
				{
					type: "text",
					tagName: "p",
					attributes: { class: "pbk-compound__body" },
					style: {
						color: "#475569",
						margin: "0"
					},
					content: "Short description of the feature. Nested text is editable."
				}
			]
		} } }), t.addType("pbk-compound-feature-grid", { model: { defaults: {
			name: "Feature grid",
			tagName: "section",
			attributes: {
				class: "pbk-compound pbk-compound--feature-grid",
				"data-pbk-compound": "feature-grid"
			},
			style: { padding: "3rem 1.5rem" },
			components: [{
				tagName: "div",
				attributes: { class: "pbk-compound__inner" },
				style: {
					"max-width": "1100px",
					margin: "0 auto"
				},
				components: [{
					type: "text",
					tagName: "h2",
					style: {
						"text-align": "center",
						"margin-bottom": "2rem"
					},
					content: "Why teams choose us"
				}, {
					tagName: "div",
					attributes: { class: "pbk-compound__grid" },
					style: {
						display: "grid",
						"grid-template-columns": "repeat(3, minmax(0, 1fr))",
						gap: "1rem"
					},
					components: [
						{ type: "pbk-compound-feature-card" },
						{ type: "pbk-compound-feature-card" },
						{ type: "pbk-compound-feature-card" }
					]
				}]
			}]
		} } }), t.addType("pbk-compound-cta", { model: { defaults: {
			name: "CTA banner",
			tagName: "section",
			attributes: {
				class: "pbk-compound pbk-compound--cta",
				"data-pbk-compound": "cta"
			},
			style: {
				padding: "2.5rem 1.5rem",
				background: "linear-gradient(135deg, #1d4ed8, #0ea5e9)",
				color: "#fff",
				"border-radius": "0.75rem",
				margin: "1rem 0"
			},
			components: [{
				tagName: "div",
				style: {
					"max-width": "800px",
					margin: "0 auto",
					display: "flex",
					"align-items": "center",
					"justify-content": "space-between",
					gap: "1.5rem",
					"flex-wrap": "wrap"
				},
				components: [{
					tagName: "div",
					components: [{
						type: "text",
						tagName: "h2",
						style: { margin: "0 0 0.35rem" },
						content: "Ready to publish?"
					}, {
						type: "text",
						tagName: "p",
						style: {
							margin: "0",
							opacity: "0.95"
						},
						content: "Save the canvas and open the public preview."
					}]
				}, {
					type: "link",
					attributes: {
						href: "#",
						class: "pbk-btn"
					},
					style: {
						display: "inline-block",
						padding: "0.75rem 1.25rem",
						background: "#fff",
						color: "#1d4ed8",
						"text-decoration": "none",
						"border-radius": "0.375rem",
						"font-weight": "600"
					},
					content: "Start now"
				}]
			}]
		} } }), t.addType("pbk-compound-testimonial", { model: { defaults: {
			name: "Testimonial",
			tagName: "blockquote",
			attributes: {
				class: "pbk-compound pbk-compound--testimonial",
				"data-pbk-compound": "testimonial"
			},
			style: {
				padding: "2rem",
				"border-left": "4px solid #0ea5e9",
				background: "#f8fafc",
				"border-radius": "0 0.75rem 0.75rem 0",
				margin: "1rem 0"
			},
			components: [{
				type: "text",
				tagName: "p",
				attributes: { class: "pbk-compound__quote" },
				style: {
					"font-size": "1.125rem",
					"font-style": "italic",
					"margin-bottom": "1rem"
				},
				content: "“This compound block nests quote + author so editors can restyle each part.”"
			}, {
				tagName: "footer",
				attributes: { class: "pbk-compound__author" },
				style: {
					display: "flex",
					"align-items": "center",
					gap: "0.75rem"
				},
				components: [{
					type: "image",
					attributes: {
						src: "https://via.placeholder.com/48",
						alt: "Author",
						width: "48",
						height: "48"
					},
					style: {
						"border-radius": "999px",
						width: "48px",
						height: "48px",
						"object-fit": "cover"
					}
				}, {
					tagName: "div",
					components: [{
						type: "text",
						tagName: "strong",
						content: "Alex Rivera"
					}, {
						type: "text",
						tagName: "div",
						style: {
							color: "#64748b",
							"font-size": "0.875rem"
						},
						content: "Product designer"
					}]
				}]
			}]
		} } }), t.addType("pbk-compound-pricing", { model: { defaults: {
			name: "Pricing card",
			tagName: "article",
			attributes: {
				class: "pbk-compound pbk-compound--pricing",
				"data-pbk-compound": "pricing"
			},
			style: {
				padding: "2rem",
				border: "1px solid #cbd5e1",
				"border-radius": "1rem",
				"text-align": "center",
				background: "#fff",
				"max-width": "360px"
			},
			components: [
				{
					type: "text",
					tagName: "h3",
					content: "Pro"
				},
				{
					type: "text",
					tagName: "p",
					attributes: { class: "pbk-compound__price" },
					style: {
						"font-size": "2.25rem",
						"font-weight": "700",
						margin: "0.5rem 0 1rem"
					},
					content: "€29"
				},
				{
					type: "text",
					tagName: "p",
					style: {
						color: "#64748b",
						"margin-bottom": "1.25rem"
					},
					content: "per editor / month"
				},
				{
					tagName: "ul",
					attributes: { class: "pbk-compound__features" },
					style: {
						"list-style": "none",
						padding: "0",
						margin: "0 0 1.5rem",
						"text-align": "left"
					},
					components: [
						{
							type: "text",
							tagName: "li",
							style: {
								padding: "0.35rem 0",
								"border-bottom": "1px solid #e2e8f0"
							},
							content: "Unlimited pages"
						},
						{
							type: "text",
							tagName: "li",
							style: {
								padding: "0.35rem 0",
								"border-bottom": "1px solid #e2e8f0"
							},
							content: "Locale-aware canvas"
						},
						{
							type: "text",
							tagName: "li",
							style: { padding: "0.35rem 0" },
							content: "Custom compound blocks"
						}
					]
				},
				{
					type: "link",
					attributes: { href: "#" },
					style: {
						display: "inline-block",
						padding: "0.75rem 1.25rem",
						background: "#0f172a",
						color: "#fff",
						"text-decoration": "none",
						"border-radius": "0.375rem"
					},
					content: "Choose plan"
				}
			]
		} } }), t.addType("pbk-compound-media-split", { model: { defaults: {
			name: "Media + text",
			tagName: "section",
			attributes: {
				class: "pbk-compound pbk-compound--media-split",
				"data-pbk-compound": "media-split"
			},
			style: { padding: "2rem 1rem" },
			components: [{
				tagName: "div",
				style: {
					display: "grid",
					"grid-template-columns": "1fr 1fr",
					gap: "2rem",
					"align-items": "center",
					"max-width": "1100px",
					margin: "0 auto"
				},
				components: [{
					type: "image",
					attributes: {
						src: "https://via.placeholder.com/640x400",
						alt: "Media"
					},
					style: {
						width: "100%",
						height: "auto",
						"border-radius": "0.75rem"
					}
				}, {
					tagName: "div",
					components: [
						{
							type: "text",
							tagName: "h2",
							content: "Compose rich layouts"
						},
						{
							type: "text",
							tagName: "p",
							style: { color: "#475569" },
							content: "This split compound nests image + copy. Drag either child or restyle from the Style Manager."
						},
						{
							type: "link",
							attributes: { href: "#" },
							style: {
								display: "inline-block",
								"margin-top": "0.75rem",
								padding: "0.65rem 1rem",
								background: "#0ea5e9",
								color: "#fff",
								"text-decoration": "none",
								"border-radius": "0.375rem"
							},
							content: "Explore"
						}
					]
				}]
			}]
		} } }), t.addType("pbk-compound-stats", { model: { defaults: {
			name: "Stats row",
			tagName: "section",
			attributes: {
				class: "pbk-compound pbk-compound--stats",
				"data-pbk-compound": "stats"
			},
			style: {
				padding: "2rem 1rem",
				background: "#f1f5f9"
			},
			components: [{
				tagName: "div",
				style: {
					display: "grid",
					"grid-template-columns": "repeat(3, 1fr)",
					gap: "1rem",
					"max-width": "900px",
					margin: "0 auto",
					"text-align": "center"
				},
				components: [
					{
						tagName: "div",
						components: [{
							type: "text",
							tagName: "div",
							style: {
								"font-size": "2rem",
								"font-weight": "700"
							},
							content: "120+"
						}, {
							type: "text",
							tagName: "div",
							style: { color: "#64748b" },
							content: "Pages published"
						}]
					},
					{
						tagName: "div",
						components: [{
							type: "text",
							tagName: "div",
							style: {
								"font-size": "2rem",
								"font-weight": "700"
							},
							content: "7"
						}, {
							type: "text",
							tagName: "div",
							style: { color: "#64748b" },
							content: "Locales ready"
						}]
					},
					{
						tagName: "div",
						components: [{
							type: "text",
							tagName: "div",
							style: {
								"font-size": "2rem",
								"font-weight": "700"
							},
							content: "99%"
						}, {
							type: "text",
							tagName: "div",
							style: { color: "#64748b" },
							content: "Editor satisfaction"
						}]
					}
				]
			}]
		} } }), t.addType("pbk-compound-faq", { model: { defaults: {
			name: "FAQ item",
			tagName: "details",
			attributes: {
				class: "pbk-compound pbk-compound--faq",
				"data-pbk-compound": "faq",
				open: !0
			},
			style: {
				padding: "1rem 1.25rem",
				border: "1px solid #e2e8f0",
				"border-radius": "0.5rem",
				margin: "0.5rem 0",
				background: "#fff"
			},
			components: [{
				type: "text",
				tagName: "summary",
				style: {
					"font-weight": "600",
					cursor: "pointer"
				},
				content: "How do I add my own compound block?"
			}, {
				type: "text",
				tagName: "p",
				style: {
					margin: "0.75rem 0 0",
					color: "#475569"
				},
				content: "Register a DomComponents type with nested `components`, then expose it in BlockManager (see docs/USAGE.md)."
			}]
		} } }), e.add("pbk-compound-hero", {
			label: "Hero",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\"><rect x=\"2\" y=\"4\" width=\"20\" height=\"16\" rx=\"2\" fill=\"none\" stroke=\"currentColor\"/><path d=\"M6 14h8M6 10h12\" stroke=\"currentColor\"/></svg>",
			content: { type: "pbk-compound-hero" }
		}), e.add("pbk-compound-feature-grid", {
			label: "Feature grid",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\"><rect x=\"2\" y=\"4\" width=\"6\" height=\"16\" rx=\"1\" fill=\"none\" stroke=\"currentColor\"/><rect x=\"9\" y=\"4\" width=\"6\" height=\"16\" rx=\"1\" fill=\"none\" stroke=\"currentColor\"/><rect x=\"16\" y=\"4\" width=\"6\" height=\"16\" rx=\"1\" fill=\"none\" stroke=\"currentColor\"/></svg>",
			content: { type: "pbk-compound-feature-grid" }
		}), e.add("pbk-compound-feature-card", {
			label: "Feature card",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"/><circle cx=\"8\" cy=\"10\" r=\"2\"/><path d=\"M6 16h4M14 10h4M14 14h4\"/></svg>",
			content: { type: "pbk-compound-feature-card" }
		}), e.add("pbk-compound-cta", {
			label: "CTA banner",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><rect x=\"2\" y=\"7\" width=\"20\" height=\"10\" rx=\"2\"/><path d=\"M14 12h4M16 10v4\"/></svg>",
			content: { type: "pbk-compound-cta" }
		}), e.add("pbk-compound-testimonial", {
			label: "Testimonial",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><path d=\"M8 11h3v5H6v-3a3 3 0 0 1 2-3zm8 0h3v5h-5v-3a3 3 0 0 1 2-3z\"/><path d=\"M8 11V9a4 4 0 0 1 4-4M16 11V9a4 4 0 0 1 4-4\"/></svg>",
			content: { type: "pbk-compound-testimonial" }
		}), e.add("pbk-compound-pricing", {
			label: "Pricing card",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><rect x=\"4\" y=\"3\" width=\"16\" height=\"18\" rx=\"2\"/><path d=\"M8 8h8M8 12h5M9 16h6\"/></svg>",
			content: { type: "pbk-compound-pricing" }
		}), e.add("pbk-compound-media-split", {
			label: "Media + text",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><rect x=\"2\" y=\"5\" width=\"9\" height=\"14\" rx=\"1\"/><path d=\"M14 8h8M14 12h6M14 16h4\"/></svg>",
			content: { type: "pbk-compound-media-split" }
		}), e.add("pbk-compound-stats", {
			label: "Stats row",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><path d=\"M4 18V9M10 18V5M16 18v-7M22 18H2\"/></svg>",
			content: { type: "pbk-compound-stats" }
		}), e.add("pbk-compound-faq", {
			label: "FAQ item",
			category: "Compound",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M9.5 9.5a2.5 2.5 0 0 1 4.6 1.2c0 1.5-2.1 2-2.1 3.3M12 17h.01\"/></svg>",
			content: { type: "pbk-compound-faq" }
		})), (Array.isArray(S.blockPacks) ? S.blockPacks : []).forEach(function(t) {
			if (t && typeof t == "object") {
				var n = Array.isArray(t.blocks) ? t.blocks : [], r = t.name || "Host";
				n.forEach(function(t) {
					if (t && t.id) {
						var n = {
							label: t.label || t.id,
							category: t.category || r,
							content: t.content == null ? "<div></div>" : t.content
						};
						t.media && (n.media = t.media), t.attributes && typeof t.attributes == "object" && (n.attributes = t.attributes), e.add(String(t.id), n);
					}
				});
			}
		}), w && e.add("pbk-custom-html", {
			label: "Custom HTML",
			category: "Extra",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><path d=\"M8 8l-4 4 4 4M16 8l4 4-4 4M13 6l-2 12\"/></svg>",
			content: {
				type: "default",
				tagName: "div",
				attributes: {
					class: "pbk-custom-html",
					"data-pbk-custom": "1"
				},
				content: "<div class=\"pbk-custom-placeholder\">Custom HTML block — edit in code view</div>"
			}
		}), C && e.add("pbk-script", {
			label: "Script",
			category: "Extra",
			media: "<svg viewBox=\"0 0 24 24\" width=\"24\" height=\"24\" fill=\"none\" stroke=\"currentColor\"><rect x=\"4\" y=\"3\" width=\"16\" height=\"18\" rx=\"2\"/><path d=\"M9 9h6M9 13h4\"/></svg>",
			content: "<script>/* custom script */<\/script>"
		}), D.enabled !== !1 && D.canvasHelpers !== !1) {
			var n = Array.isArray(D.variables) ? D.variables : [];
			n.length || (n = [
				{
					name: "title",
					sample: "{{ title }}",
					label: "Page title"
				},
				{
					name: "locale",
					sample: "{{ locale }}",
					label: "Locale"
				},
				{
					name: "pageKey",
					sample: "{{ pageKey }}",
					label: "Page key"
				},
				{
					name: "slug",
					sample: "{{ slug }}",
					label: "Slug"
				},
				{
					name: "status",
					sample: "{{ status }}",
					label: "Status"
				}
			]), n.forEach(function(t) {
				var n = t.sample || "{{ " + t.name + " }}";
				e.add("pbk-twig-" + String(t.name).replace(/[^a-z0-9_-]/gi, "-"), {
					label: t.label || t.name,
					category: "Twig",
					content: "<span class=\"pbk-twig-var\" data-pbk-twig=\"" + String(t.name).replace(/"/g, "") + "\" style=\"display:inline;padding:0 .15rem;background:#fef3c7;border:1px dashed #d97706;border-radius:.25rem;font-family:ui-monospace,monospace;font-size:.9em\">" + n + "</span>"
				});
			}), e.add("pbk-twig-if-locale", {
				label: "If locale",
				category: "Twig",
				content: "{% if locale == \"es\" %}<p>Contenido ES</p>{% else %}<p>EN content</p>{% endif %}"
			}), e.add("pbk-twig-title-heading", {
				label: "Title heading",
				category: "Twig",
				content: "<h1>{{ title }}</h1><p class=\"pbk-muted\">{{ pageKey }} · {{ locale }}</p>"
			});
		}
		var r = Array.isArray(S.contentFields) ? S.contentFields : [];
		if (r.forEach(function(t) {
			if (t && t.key) {
				var n = t.sample || "[[fields." + t.key + "]]";
				e.add("pbk-field-" + String(t.key).replace(/[^a-z0-9_-]/gi, "-"), {
					label: (t.label || t.key) + (t.type ? " (" + t.type + ")" : ""),
					category: "Content fields",
					content: "<span class=\"pbk-content-field\" data-pbk-field=\"" + String(t.key).replace(/"/g, "") + "\" style=\"display:inline;padding:0 .15rem;background:#dbeafe;border:1px dashed #2563eb;border-radius:.25rem;font-family:ui-monospace,monospace;font-size:.9em\">" + n + "</span>"
				});
			}
		}), r.length && e.add("pbk-field-slot-help", {
			label: "Slot help",
			category: "Content fields",
			content: "<p class=\"pbk-muted\" style=\"font-size:.85rem\">Use <code>[[fields.key]]</code> (no Twig) or <code>{{ fields.key }}</code> (Twig). Nested: <code>[[fields.group.sub]]</code>, <code>[[fields.list.0.item]]</code>.</p>"
		}), E) {
			var i = [
				{
					type: "text",
					name: "title",
					label: "Title attr"
				},
				{
					type: "text",
					name: "aria-label",
					label: "ARIA label"
				},
				{
					type: "text",
					name: "aria-labelledby",
					label: "ARIA labelledby"
				},
				{
					type: "text",
					name: "aria-describedby",
					label: "ARIA describedby"
				},
				{
					type: "text",
					name: "role",
					label: "Role"
				},
				{
					type: "checkbox",
					name: "aria-hidden",
					label: "ARIA hidden",
					valueTrue: "true",
					valueFalse: ""
				}
			];
			[
				"default",
				"text",
				"link",
				"image",
				"video",
				"map"
			].forEach(function(e) {
				try {
					var n = t.getType(e);
					if (!n || !n.model) return;
					var r = n.model.prototype.defaults || {}, a = Array.isArray(r.traits) ? r.traits.slice() : [], o = a.map(function(e) {
						return typeof e == "string" ? e : e.name;
					});
					i.forEach(function(e) {
						o.indexOf(e.name) === -1 && a.push(e);
					}), e === "image" && o.indexOf("alt") === -1 && a.unshift({
						type: "text",
						name: "alt",
						label: "Alt text"
					}), t.addType(e, { model: { defaults: Object.assign({}, r, { traits: a }) } });
				} catch {}
			}), e.add("pbk-a11y-skip", {
				label: "Skip link",
				category: "A11y",
				content: "<a class=\"pbk-skip-link\" href=\"#pbk-main-content\">Skip to content</a>"
			}), e.add("pbk-a11y-main", {
				label: "Main landmark",
				category: "A11y",
				content: "<main id=\"pbk-main-content\" class=\"pbk-landmark pbk-landmark--main\" role=\"main\" aria-label=\"Main content\" style=\"padding:1.5rem;\"><h2>Main content</h2><p>Primary page content goes here.</p></main>"
			}), e.add("pbk-a11y-nav", {
				label: "Nav landmark",
				category: "A11y",
				content: "<nav class=\"pbk-landmark pbk-landmark--nav\" role=\"navigation\" aria-label=\"Primary\" style=\"padding:1rem;\"><ul style=\"display:flex;gap:1rem;list-style:none;margin:0;padding:0;\"><li><a href=\"#\">Home</a></li><li><a href=\"#\">About</a></li><li><a href=\"#\">Contact</a></li></ul></nav>"
			}), e.add("pbk-a11y-aside", {
				label: "Aside landmark",
				category: "A11y",
				content: "<aside class=\"pbk-landmark pbk-landmark--aside\" role=\"complementary\" aria-label=\"Sidebar\" style=\"padding:1rem;background:#f8fafc;\"><h2>Related</h2><p> complementary content.</p></aside>"
			}), e.add("pbk-a11y-footer", {
				label: "Footer landmark",
				category: "A11y",
				content: "<footer class=\"pbk-landmark pbk-landmark--footer\" role=\"contentinfo\" aria-label=\"Footer\" style=\"padding:1.5rem;border-top:1px solid #e2e8f0;\"><p>© Your brand</p></footer>"
			}), e.add("pbk-a11y-decorative", {
				label: "Decorative icon",
				category: "A11y",
				content: "<span class=\"pbk-decorative-icon\" aria-hidden=\"true\" style=\"display:inline-flex;width:2.5rem;height:2.5rem;align-items:center;justify-content:center;border-radius:999px;background:#e2e8f0;font-size:1.25rem;\">★</span>"
			}), e.add("pbk-a11y-figure", {
				label: "Figure + figcaption",
				category: "A11y",
				content: "<figure style=\"margin:0;\"><img src=\"https://picsum.photos/seed/pbk-a11y/640/360\" alt=\"Describe the image for screen readers\" width=\"640\" height=\"360\" style=\"max-width:100%;height:auto;border-radius:.5rem;\"><figcaption style=\"margin-top:.5rem;color:#64748b;font-size:.875rem;\">Caption that clarifies the image.</figcaption></figure>"
			});
		}
		if (r.length) {
			var a = [{
				id: "",
				name: "— None —"
			}];
			r.forEach(function(e) {
				e && e.key && e.bind !== "none" && a.push({
					id: e.key,
					name: (e.label || e.key) + (e.type ? " (" + e.type + ")" : "")
				});
			});
			function e(e, t) {
				if (t) {
					for (var n = null, i = 0; i < r.length; i++) if (r[i] && r[i].key === t) {
						n = r[i];
						break;
					}
					if (n) {
						var a = "[[fields." + n.key + "]]", o = e.get("type");
						if (o === "image" || n.bind === "src") {
							e.addAttributes({ src: a });
							try {
								e.set("src", a);
							} catch {}
						} else if (o === "link") {
							var s = e.components();
							s && s.length ? s.each(function(e) {
								(e.is("text") || e.get("type") === "textnode" || e.get("type") === "text") && e.set("content", a);
							}) : e.components(a);
						} else {
							e.set("content", a);
							try {
								e.components && e.components().length === 0 && e.components(a);
							} catch {}
						}
					}
				}
			}
			[
				"text",
				"link",
				"image"
			].forEach(function(e) {
				try {
					var n = t.getType(e);
					if (!n || !n.model) return;
					var r = n.model.prototype.defaults || {}, i = Array.isArray(r.traits) ? r.traits.slice() : [];
					i.map(function(e) {
						return typeof e == "string" ? e : e.name;
					}).indexOf("pbk-dynamic-tag") === -1 && i.push({
						type: "select",
						name: "pbk-dynamic-tag",
						label: "Dynamic tag",
						options: a,
						changeProp: 1
					}), t.addType(e, { model: { defaults: Object.assign({}, r, { traits: i }) } });
				} catch {}
			}), R.on("component:selected", function(t) {
				t && typeof t.on == "function" && (t.off("change:pbk-dynamic-tag"), t.on("change:pbk-dynamic-tag", function() {
					e(t, t.get("pbk-dynamic-tag"));
				}));
			});
		}
	}
	U(), V(N), A && (typeof R.onReady == "function" ? R.onReady(function() {
		_(R, A);
	}) : _(R, A)), j.forEach(function(e) {
		e.addEventListener("click", function(t) {
			t.preventDefault();
			var n = e.getAttribute("data-pbk-locale-tab");
			n && n !== N && (H(), V(n));
		});
	});
	function W(e, t) {
		return fetch(e, {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				"X-CSRF-TOKEN": y || "",
				Accept: "application/json"
			},
			body: JSON.stringify(t)
		}).then(function(e) {
			return e.json().then(function(t) {
				if (!e.ok) throw Error(t && (t.message || t.error) || "HTTP " + e.status);
				return t;
			});
		});
	}
	function G() {
		return l ? (H(), z("Saving…"), W(l, {
			structure: O,
			widgetPropsByLocale: {},
			baseToken: b
		}).then(function(e) {
			return e && typeof e.token == "string" && (b = e.token), z("Saved."), !0;
		}).catch(function(e) {
			return z(e instanceof Error ? e.message : "Save failed", !0), !1;
		})) : (z("Save URL missing", !0), Promise.resolve(!1));
	}
	function K(e) {
		o.setAttribute("data-pbk-page-status", e);
		var t = document.querySelector("[data-pbk-status-badge]");
		if (t) {
			t.setAttribute("data-pbk-status-value", e), t.textContent = e === "published" ? v : p;
			var n = t.getAttribute(e === "published" ? "data-pbk-class-published" : "data-pbk-class-draft");
			n !== null && (t.className = n);
		}
		document.querySelectorAll("[data-pbk-action=\"publish\"]").forEach(function(t) {
			t.hidden = e === "published";
		}), document.querySelectorAll("[data-pbk-action=\"unpublish\"]").forEach(function(t) {
			t.hidden = e !== "published";
		});
	}
	function q() {
		return u ? G().then(function(e) {
			if (e) return z("Publishing…"), W(u, {}).then(function(e) {
				K(typeof e.status == "string" ? e.status : "published"), z("Published.");
			});
		}).catch(function(e) {
			z(e instanceof Error ? e.message : "Publish failed", !0);
		}) : (z("Publish URL missing", !0), Promise.resolve());
	}
	function J() {
		return d ? (z("Moving to draft…"), W(d, {}).then(function(e) {
			K(typeof e.status == "string" ? e.status : "draft"), z("Saved as draft. Public /p/… returns 404 until published again.");
		}).catch(function(e) {
			z(e instanceof Error ? e.message : "Unpublish failed", !0);
		})) : (z("Unpublish URL missing", !0), Promise.resolve());
	}
	document.querySelectorAll("[data-pbk-action=\"save\"]").forEach(function(e) {
		e.addEventListener("click", function() {
			G();
		});
	}), document.querySelectorAll("[data-pbk-action=\"publish\"]").forEach(function(e) {
		e.addEventListener("click", function() {
			q();
		});
	}), document.querySelectorAll("[data-pbk-action=\"unpublish\"]").forEach(function(e) {
		e.addEventListener("click", function() {
			J();
		});
	});
}
function b(e) {
	console.error(e);
	let t = document.querySelector("[data-pbk-status]");
	t && h(t, "GrapesJS boot error: " + (e instanceof Error ? e.message : String(e)), !0);
}
export { y as boot, v as bootCanvas, _ as focusSection, f as importDefault, m as loadGrapesStack, b as reportBootError };
