export default function useCurrencyFormatter() {
  /**
   * Format a numeric value as currency
   * @param {number} value - The value to format
   * @param {string} currency - Currency code (default: 'USD')
   * @param {number} minimumFractionDigits - Minimum fraction digits (default: 0)
   * @param {string} locale - Locale for formatting (default: 'en-US')
   * @returns {string} Formatted currency string
   */
  const formatCurrency = (value, currency = 'TZS', minimumFractionDigits = 0, locale = 'en-US') => {
    if (value === null || value === undefined) return formatCurrency(0, currency, minimumFractionDigits, locale);
    
    return new Intl.NumberFormat(locale, {
      style: 'currency',
      currency: currency,
      minimumFractionDigits: minimumFractionDigits,
      maximumFractionDigits: 2
    }).format(value);
  };

  /**
   * Format a numeric value as a compact currency (e.g., $1.2K)
   * @param {number} value - The value to format
   * @param {string} currency - Currency code (default: 'USD')
   * @param {string} locale - Locale for formatting (default: 'en-US')
   * @returns {string} Formatted compact currency string
   */
  const formatCompactCurrency = (value, currency = 'TZS', locale = 'en-US') => {
    if (value === null || value === undefined) return formatCompactCurrency(0, currency, locale);
    
    return new Intl.NumberFormat(locale, {
      style: 'currency',
      currency: currency,
      notation: 'compact',
      compactDisplay: 'short'
    }).format(value);
  };

  return {
    formatCurrency,
    formatCompactCurrency
  };
} 