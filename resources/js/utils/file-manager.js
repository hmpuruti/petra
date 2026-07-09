/**
 * Laravel File Manager integration
 * Based on https://unisharp.github.io/laravel-filemanager/integration
 */

/**
 * Open file manager window
 * 
 * @param {Object} options Configuration options
 * @param {Function} callback Callback function that receives selected items
 */
const openFileManager = (options = {}, callback) => {
  const defaults = {
    type: 'image',                      // 'image' or 'file'
    prefix: '/admin/laravel-filemanager', // The route prefix for the file manager
    multiple: false,                    // Allow multiple selections
  };
  
  const config = { ...defaults, ...options };
  
  // Store the callback function so it can be accessed in the popup
  window.SetUrl = callback;
  
  // Build the URL with the specified type
  const url = `${config.prefix}?type=${config.type}`;
  
  // Open the file manager in a popup window
  const popup = window.open(
    url, 
    'FileManager', 
    'width=900,height=600'
  );
  
  // Focus the popup
  popup.focus();
};

export { openFileManager }; 