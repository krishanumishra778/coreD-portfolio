import type { Field } from '../schema/engine'

/** Plain-language error text. Codes come from the engine and from the server (same codes). */
export function errorText(f: Field | undefined, code: string): string {
  const max = f?.max
  switch (code) {
    case 'required':
      if (f?.type === 'ack') return 'Tick this box to confirm before you continue.'
      if (f?.type === 'single' || f?.type === 'select') return 'Choose an answer to continue.'
      if (f?.type === 'multi') return 'Choose at least one option to continue.'
      return 'Answer this question to continue.'
    case 'too_long': return `Use ${max?.toLocaleString('en-US') ?? 'fewer'} characters or fewer.`
    case 'too_short': return `Use at least ${f?.min ?? 2} characters.`
    case 'out_of_range': return 'Enter an amount between 0 and ' + (f?.max ?? 0).toLocaleString('en-US') + '.'
    case 'lt_min': return 'This must be the same as or more than the “From” amount.'
    case 'invalid_option': return 'Choose one of the options shown.'
    case 'invalid':
      if (f?.type === 'email') return 'Enter an email address like name@company.com.'
      if (f?.type === 'tel' || f?.pattern === 'e164') return 'Enter the number with its country code, like +971 50 123 4567.'
      if (f?.type === 'url') return 'Enter a full web address that starts with https://.'
      if (f?.pattern === 'domain') return 'Enter a domain like example.com, without https:// or www.'
      if (f?.type === 'date') return 'Enter a real date.'
      if (f?.type === 'number') return 'Enter a number, without commas or currency symbols.'
      return 'Check this answer.'
    default: return 'Check this answer.'
  }
}

export const uploadReason: Record<string, string> = {
  file_type: 'This file type isn’t accepted here.',
  file_size: 'This file is larger than the limit for its type.',
  session_limit: 'You’ve reached the file limit for one brief. Add a link for anything else.',
  signature: 'The file’s contents don’t match its type, so it wasn’t accepted.',
  image_invalid: 'We couldn’t read this image. Try exporting it again as PNG or JPEG.',
  pdf_active_content: 'This PDF contains scripts or embedded actions. Export a plain PDF and try again.',
  image_decode: 'We couldn’t read this image. Try exporting it again as PNG or JPEG.',
  malware: 'This file was blocked by a malware check.',
  incomplete: 'Part of the file didn’t arrive. Remove it and try again.',
  size_mismatch: 'The file changed while it was uploading. Remove it and try again.',
  network: 'The connection dropped.',
  rate_limited: 'Too many uploads at once. Wait a minute and retry.',
  session: 'Your session ended. Refresh the page to start a new one.',
  uploads_disabled: 'File uploads are switched off right now. You can add links instead.',
  service: 'Choose a valid service for this file.',
}

export const bytes = (n: number) =>
  n >= 1048576 ? `${(n / 1048576).toFixed(n >= 10485760 ? 0 : 1)} MB` : `${Math.max(1, Math.round(n / 1024))} KB`
