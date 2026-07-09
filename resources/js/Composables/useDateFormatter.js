export default function useDateFormatter() {
  /**
   * Format a date in standard format
   * @param {Date|string} date - Date to format
   * @param {Object} options - Formatting options
   * @param {string} locale - Locale for formatting (default: 'en-US')
   * @returns {string} Formatted date string
   */
  const formatDate = (date, options = {
    year: 'numeric', 
    month: 'short', 
    day: 'numeric'
  }, locale = 'en-US') => {
    if (!date) return 'N/A';
    
    const dateObj = date instanceof Date ? date : new Date(date);
    if (isNaN(dateObj.getTime())) return 'Invalid date';
    
    return dateObj.toLocaleDateString(locale, options);
  };

  /**
   * Format a date with time
   * @param {Date|string} date - Date to format
   * @param {string} locale - Locale for formatting (default: 'en-US')
   * @returns {string} Formatted date string with time
   */
  const formatDateTime = (date, locale = 'en-US') => {
    if (!date) return 'N/A';
    
    const dateObj = date instanceof Date ? date : new Date(date);
    if (isNaN(dateObj.getTime())) return 'Invalid date';
    
    return dateObj.toLocaleDateString(locale, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  };

  /**
   * Format a date as relative time (e.g., "2 hours ago")
   * @param {Date|string} date - Date to format
   * @returns {string} Relative time string
   */
  const formatRelativeTime = (date) => {
    if (!date) return 'N/A';
    
    const dateObj = date instanceof Date ? date : new Date(date);
    if (isNaN(dateObj.getTime())) return 'Invalid date';
    
    const now = new Date();
    const diffInSeconds = Math.floor((now - dateObj) / 1000);
    
    if (diffInSeconds < 60) return `${diffInSeconds} seconds ago`;
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)} minutes ago`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)} hours ago`;
    if (diffInSeconds < 2592000) return `${Math.floor(diffInSeconds / 86400)} days ago`;
    if (diffInSeconds < 31536000) return `${Math.floor(diffInSeconds / 2592000)} months ago`;
    return `${Math.floor(diffInSeconds / 31536000)} years ago`;
  };

  return {
    formatDate,
    formatDateTime,
    formatRelativeTime
  };
} 