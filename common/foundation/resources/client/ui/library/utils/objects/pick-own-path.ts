// Read settings and sort values without walking inherited properties.
export function pickOwnPath(path: string, value: unknown): unknown {
  const segments = path.replace(/\[/g, '.').replace(/\]/g, '').split('.');
  for (const segment of segments) {
    if (
      value === null ||
      typeof value !== 'object' ||
      segment === '__proto__' ||
      segment === 'constructor' ||
      segment === 'prototype'
    ) {
      return undefined;
    }

    const key =
      Array.isArray(value) && /^-\d+$/.test(segment)
        ? String(value.length + Number(segment))
        : segment;
    if (!Object.prototype.hasOwnProperty.call(value, key)) {
      return undefined;
    }
    value = (value as Record<string, unknown>)[key];
  }
  return value;
}
