export const getImageUrl = (path, defaultUrl) => {
  if (!path)
    return (
      defaultUrl || "https://ui-avatars.com/api/?name=User&background=random"
    );

  if (path.startsWith("http") || path.startsWith("https")) {
    return path;
  }

  const backendUrl =
    import.meta.env.VITE_BACKEND_URL || "http://localhost:8000";
  // Remove leading slash from path if present to avoid double slash
  const cleanPath = path.startsWith("/") ? path.substring(1) : path;

  return `${backendUrl}/serve-storage.php?path=${cleanPath}`;
};
