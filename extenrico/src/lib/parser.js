// src/lib/parser.js

export class Readability {
    constructor(doc) {
        this._doc = doc;
        this._articleTitle = '';
        this._articleByline = '';
        this._articleDir = '';
    }

    parse() {
        const clone = this._doc.cloneNode(true);
        this._removeScripts(clone);
        this._prepDocument(clone);

        this._articleTitle = this._getArticleTitle(clone);
        const articleContent = this._grabArticle(clone);

        if (!articleContent) {
            return null;
        }

        const markdown = this._convertToMarkdown(articleContent);
        // Use textContent or innerText depending on what's available (JSDOM/Browser diffs)
        const textContent = articleContent.textContent || articleContent.innerText || '';

        return {
            title: this._articleTitle,
            content: articleContent.innerHTML,
            textContent: textContent,
            markdown: markdown,
            length: textContent.length,
            excerpt: textContent.substring(0, 150) + '...',
            byline: this._articleByline,
            dir: this._articleDir
        };
    }

    _removeScripts(doc) {
        const scripts = doc.querySelectorAll('script, noscript, style, iframe, object, embed, template');
        scripts.forEach(node => node.remove());
    }

    _prepDocument(doc) {
        // Remove unlikely candidates based on class/id
        const unlikelyCandidates = /combx|comment|community|disqus|extra|foot|header|menu|remark|rss|shoutbox|sidebar|sponsor|ad-break|agegate|pagination|pager|popup/i;
        const okMaybeCandidates = /and|article|body|column|main|shadow/i;

        const nodes = doc.querySelectorAll('*');
        nodes.forEach(node => {
            const matchString = (node.className || '') + ' ' + (node.id || '');
            if (unlikelyCandidates.test(matchString) && !okMaybeCandidates.test(matchString) && node.tagName !== 'BODY' && node.tagName !== 'HTML') {
                node.remove();
            }
        });
    }

    _getArticleTitle(doc) {
        let title = doc.title;
        // Heuristics to clean title could be added here
        return title;
    }

    _grabArticle(doc) {
        // 1. Check for semantic tags
        let main = doc.querySelector('main, article');
        if (main) return main;

        // 2. Score nodes
        const stripTags = ['p', 'td', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
        const textNodes = [];
        const scores = new Map();

        const calcScore = (node) => {
            let score = 0;
            if (node.tagName === 'DIV') score += 5;
            if (node.tagName === 'PRE') score += 3;
            if (node.tagName === 'BLOCKQUOTE') score += 3;
            if (node.tagName === 'ADDRESS') score -= 3;
            if (node.tagName === 'OL' || node.tagName === 'UL') score -= 3;
            if (node.tagName === 'DL') score -= 3;
            if (node.tagName === 'DD') score -= 3;
            if (node.tagName === 'DT') score -= 3;
            if (node.tagName === 'LI') score -= 3;
            if (node.tagName === 'FORM') score -= 3;
            if (node.tagName === 'TH') score -= 5;

            let classAndId = (node.className || '') + ' ' + (node.id || '');
            if (/article|body|content|entry|hentry|main|page|pagination|post|text|blog|story/i.test(classAndId)) {
                score += 25;
            }
            if (/hidden|^hid$| invisible|combx|comment|com-|contact|foot|footer|footnote|masthead|media|meta|outbrain|promo|related|scroll|shoutbox|sidebar|sponsor|shopping|tags|tool|widget/i.test(classAndId)) {
                score -= 25;
            }

            return score;
        };

        const paragraphs = doc.querySelectorAll('p, pre');
        paragraphs.forEach(p => {
            let parent = p.parentNode;
            if (!parent) return;

            let ungrandparent = parent.parentNode;

            if (!scores.has(parent)) {
                scores.set(parent, calcScore(parent));
            }
            if (ungrandparent && !scores.has(ungrandparent)) {
                scores.set(ungrandparent, calcScore(ungrandparent));
            }

            let contentScore = 1;
            const text = p.innerText || p.textContent || '';
            contentScore += text.split(',').length;
            contentScore += Math.min(Math.floor(text.length / 100), 3);

            scores.set(parent, scores.get(parent) + contentScore);
            if (ungrandparent) {
                scores.set(ungrandparent, scores.get(ungrandparent) + contentScore / 2);
            }
        });

        // Find the highest scoring node
        let topCandidate = null;
        let maxScore = 0;

        for (let [node, score] of scores) {
            score = score * (1 - this._getLinkDensity(node));
            if (score > maxScore) {
                maxScore = score;
                topCandidate = node;
            }
        }

        return topCandidate || doc.body;
    }

    _getLinkDensity(node) {
        if (!node) return 0;
        const links = node.querySelectorAll('a');
        const textLength = (node.innerText || node.textContent || '').length;
        let linkLength = 0;
        links.forEach(link => linkLength += (link.innerText || link.textContent || '').length);
        return textLength === 0 ? 0 : linkLength / textLength;
    }

    _convertToMarkdown(node) {
        let markdown = '';
        node.childNodes.forEach(child => {
            if (child.nodeType === 3) { // Text node
                markdown += child.textContent;
            } else if (child.nodeType === 1) { // Element node
                const tag = child.tagName.toLowerCase();
                switch (tag) {
                    case 'h1':
                        markdown += `\n# ${child.innerText}\n\n`;
                        break;
                    case 'h2':
                        markdown += `\n## ${child.innerText}\n\n`;
                        break;
                    case 'h3':
                        markdown += `\n### ${child.innerText}\n\n`;
                        break;
                    case 'p':
                        markdown += `\n${child.innerText}\n\n`;
                        break;
                    case 'ul':
                        child.querySelectorAll('li').forEach(li => {
                            markdown += `- ${li.innerText}\n`;
                        });
                        markdown += '\n';
                        break;
                    case 'ol':
                        child.querySelectorAll('li').forEach((li, index) => {
                            markdown += `${index + 1}. ${li.innerText}\n`;
                        });
                        markdown += '\n';
                        break;
                    case 'pre':
                    case 'code':
                        markdown += `\n\`\`\`\n${child.innerText}\n\`\`\`\n\n`;
                        break;
                    case 'a':
                        markdown += `[${child.innerText}](${child.href})`;
                        break;
                    case 'strong':
                    case 'b':
                        markdown += `**${child.innerText}**`;
                        break;
                    case 'em':
                    case 'i':
                        markdown += `*${child.innerText}*`;
                        break;
                    case 'img':
                        markdown += `![${child.alt}](${child.src})`;
                        break;
                    case 'div':
                    case 'section':
                    case 'article':
                        // Recurse for blocks
                        markdown += this._convertToMarkdown(child);
                        break;
                    default:
                        // Recurse for general containers or unknown tags
                        markdown += this._convertToMarkdown(child);
                }
            }
        });
        // Basic cleanup of multiple newlines
        return markdown.replace(/\n{3,}/g, '\n\n').trim();
    }
}
