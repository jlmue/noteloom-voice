/** A piece of text: plain, or a web address to show as a link. */
export interface TextPart {
    text: string;
    /** Where the link goes; missing for plain text. */
    href?: string;
}

/**
 * An address with "https://", or without it but with a path; a bare "example.org" stays text.
 */
const WEB_ADDRESS =
    /((?:https?:\/\/|(?<![\w@./-])(?:[a-z0-9-]+\.)+[a-z]{2,}\/)[^\s<>"']+)/gi;

/** Punctuation that ends a sentence, not an address: "see https://example.org." */
const TRAILING_PUNCTUATION = /[.,;:!?)\]]+$/;

/**
 * Split text at its web addresses, so they can be rendered as links while
 * everything else stays plain text.
 */
export function splitLinks(text: string): TextPart[] {
    return text.split(WEB_ADDRESS).flatMap((piece, index) => {
        // split() with one capture group puts the addresses at the odd positions.
        if (index % 2 === 0) {
            return piece === '' ? [] : [{ text: piece }];
        }

        const address = piece.replace(TRAILING_PUNCTUATION, '');
        const rest = piece.slice(address.length);

        return [
            { text: address, href: withScheme(address) },
            ...(rest === '' ? [] : [{ text: rest }]),
        ];
    });
}

function withScheme(address: string): string {
    return /^https?:\/\//i.test(address) ? address : `https://${address}`;
}
