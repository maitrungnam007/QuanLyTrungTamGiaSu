import { useState, useEffect } from 'react';
import { Star, X, Send } from 'lucide-react';
import { danhGiaAPI } from '../api/danhgiaApi';
import { toast } from 'sonner';

export default function DanhGiaModal({ tutor, phuHuynhId, onClose, onSaved }) {
  const [diem, setDiem] = useState(0);
  const [hoverDiem, setHoverDiem] = useState(0);
  const [noiDung, setNoiDung] = useState('');
  const [saving, setSaving] = useState(false);
  const [loading, setLoading] = useState(true);

  // Nếu PH đã đánh giá gia sư này thì prefill dữ liệu cũ (backend upsert)
  useEffect(() => {
    const fetchExisting = async () => {
      try {
        const res = await danhGiaAPI.getByGiaSu(tutor.gia_su_id);
        const mine = (res.data || []).find(
          (d) => String(d.phu_huynh_id) === String(phuHuynhId)
        );
        if (mine) {
          setDiem(Number(mine.diem_so) || 0);
          setNoiDung(mine.noi_dung || '');
        }
      } catch (e) {
        console.error('Lỗi tải đánh giá cũ:', e);
      } finally {
        setLoading(false);
      }
    };
    fetchExisting();
  }, [tutor.gia_su_id, phuHuynhId]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!diem) {
      toast.warning('Vui lòng chọn số sao đánh giá!');
      return;
    }
    try {
      setSaving(true);
      await danhGiaAPI.save({
        phu_huynh_id: phuHuynhId,
        gia_su_id: tutor.gia_su_id,
        diem_so: diem,
        noi_dung: noiDung.trim() || null,
      });
      toast.success('Cảm ơn bạn đã đánh giá gia sư!');
      onSaved?.(tutor.gia_su_id);
      onClose();
    } catch (error) {
      toast.error(error.message || 'Có lỗi khi lưu đánh giá');
    } finally {
      setSaving(false);
    }
  };

  const hienThiSao = hoverDiem || diem;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
      <div className="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 animate-in zoom-in-95">
        <div className="flex items-start justify-between mb-4">
          <div>
            <h3 className="text-xl font-bold text-gray-900">Đánh giá gia sư</h3>
            <p className="text-sm text-gray-500 mt-1">{tutor.ho_ten}</p>
          </div>
          <button
            onClick={onClose}
            className="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition"
          >
            <X size={20} />
          </button>
        </div>

        {loading ? (
          <div className="flex justify-center py-10">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="space-y-5">
            {/* Chọn sao */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                Số sao đánh giá <span className="text-red-500">*</span>
              </label>
              <div className="flex gap-2">
                {[1, 2, 3, 4, 5].map((s) => (
                  <button
                    key={s}
                    type="button"
                    onClick={() => setDiem(s)}
                    onMouseEnter={() => setHoverDiem(s)}
                    onMouseLeave={() => setHoverDiem(0)}
                    className="transition-transform hover:scale-110"
                  >
                    <Star
                      size={36}
                      className={
                        s <= hienThiSao
                          ? 'fill-yellow-400 text-yellow-400'
                          : 'text-gray-300'
                      }
                    />
                  </button>
                ))}
              </div>
              {diem > 0 && (
                <p className="text-sm text-gray-500 mt-2">
                  {['', 'Rất tệ', 'Chưa tốt', 'Bình thường', 'Tốt', 'Xuất sắc'][diem]}
                </p>
              )}
            </div>

            {/* Nhận xét */}
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                Nhận xét (không bắt buộc)
              </label>
              <textarea
                value={noiDung}
                onChange={(e) => setNoiDung(e.target.value)}
                rows={3}
                placeholder="Chia sẻ trải nghiệm học tập với gia sư..."
                className="w-full px-3 py-2 border border-gray-300 rounded-lg text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none"
              />
            </div>

            <div className="flex gap-3 pt-2">
              <button
                type="button"
                onClick={onClose}
                className="flex-1 py-2.5 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition"
              >
                Hủy
              </button>
              <button
                type="submit"
                disabled={saving || !diem}
                className="flex-1 py-2.5 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700 transition flex items-center justify-center gap-2 disabled:opacity-50"
              >
                {saving ? (
                  <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white"></div>
                ) : (
                  <>
                    <Send size={16} /> {diem ? 'Cập nhật đánh giá' : 'Gửi đánh giá'}
                  </>
                )}
              </button>
            </div>
          </form>
        )}
      </div>
    </div>
  );
}
