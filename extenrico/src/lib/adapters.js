// src/lib/adapters.js

export class Adapters {
    static getAdapter(url) {
        if (url.includes('github.com')) {
            return GitHubAdapter;
        } else if (url.includes('reddit.com')) {
            return RedditAdapter;
        }
        return null;
    }
}

class GitHubAdapter {
    static parse(doc) {
        const readme = doc.querySelector('.markdown-body');
        if (readme) {
            return {
                content: readme,
                title: doc.title,
                byline: 'GitHub User'
            };
        }
        return null;
    }
}

class RedditAdapter {
    static parse(doc) {
        const post = doc.querySelector('shreddit-post');
        if (post) {
            // Shadow DOM handling might be needed, but let's try basic slot access or content
            return {
                content: post, // This might need more specific handling for shadow roots
                title: doc.title,
                byline: post.getAttribute('author')
            }
        }
        // Fallback for old reddit or other views
        const content = doc.querySelector('.Post');
        if (content) {
            return {
                content: content,
                title: doc.title,
                byline: null
            }
        }
        return null;
    }
}
