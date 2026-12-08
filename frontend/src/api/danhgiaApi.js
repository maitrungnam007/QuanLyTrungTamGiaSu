/**
 * API cho Đánh giá gia sư
 */

const API_URL = import.meta.env.VITE_API_URL || 'https://quanlytrungtamgiasu.onrender.com/api';

async function request(endpoint, options = {}) {
  const token = localStorage.getItem('token');
  const headers = {
    'Content-Type': 'application/json',
    ...options.headers,
  };
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  try {
    const response = await fetch(`${API_URL}${endpoint}`, {
      ...options,
      headers,
    });
    const data = await response.json();
    if (!response.ok) {
      throw { status: response.status, ...data };
    }
    return data;
  } catch (error) {
    if (error.status) throw error;
    throw { status: 0, message: 'Không thể kết nối đến server' };
  }
}

export const danhGiaAPI = {
  /** Lấy tất cả đánh giá của một gia sư */
  getByGiaSu: (giaSuId) =>
    request(`/danhgia/giasu/${giaSuId}`, { method: 'GET' }),

  /** Lấy điểm trung bình của gia sư */
  getAverage: (giaSuId) =>
    request(`/danhgia/trungbinh/${giaSuId}`, { method: 'GET' }),

  /** Lưu/cập nhật đánh giá (mỗi PH một đánh giá cho mỗi GS) */
  save: (data) =>
    request('/danhgia/save', {
      method: 'POST',
      body: JSON.stringify(data),
    }),
};
