import { buildImageUrl, getServerUrl } from '../services/api';

export function buildProductImageUrl(imagePath, hasImage = true) {
  return buildImageUrl(getServerUrl(), imagePath, hasImage);
}

export { buildImageUrl };
