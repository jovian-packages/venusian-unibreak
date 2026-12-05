# Security Policy

## Supported versions

Venusian is pre-1.0. No 0.x release receives security fixes or advisories; fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, and steps to reproduce. Reports are read and
weighed for the release line in development; before 1.0 there is no response-time commitment.

## Security model

- Text is passed to libunibreak as UTF-8 bytes with its length, through ext-unibreak. libunibreak reads that many bytes and no more; ext-unibreak refuses a length past the string.
- libunibreak writes one byte for each byte of the text at the address of the `BreakMemory` it is handed. This package refuses memory that holds fewer bytes than the text, and memory with bytes and no address, so libunibreak never writes past it. The address itself is trusted: it is the typesetter's, never the text's.
- The language is handed to libunibreak as a string it compares with its own tags. It selects no file and no memory.
- Nothing is read from disk and nothing is written but the break memory. The package holds no memory of its own.
