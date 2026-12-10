import { useState, useEffect } from 'react'
import { authAPI } from '../api/authApi'

export default function ForgotPassword({ onClose, onBackToLogin }) {
  const [step, setStep] = useState(1)
  const [email, setEmail] = useState('')
  const [otpToken, setOtpToken] = useState('')
  const [otp, setOtp] = useState('')
  const [password, setPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [countdown, setCountdown] = useState(0)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  useEffect(() => {
    if (countdown <= 0) return
    const timer = setTimeout(() => setCountdown(countdown - 1), 1000)
    return () => clearTimeout(timer)
  }, [countdown])

  const handleSendOtp = async () => {
    if (!email) {
      setError('Vui lòng nhập email')
      return
    }
    setLoading(true)
    setError('')
    setSuccess('')

    try {
      const data = await authAPI.forgotPassword(email)
      if (data.status === 'success') {
        if (data.data?.token) {
          setOtpToken(data.data.token)
        }
        setStep(2)
        setCountdown(60)
        setSuccess(data.message || 'Đã gửi mã OTP')
      } else {
        setError(data.message || 'Không thể gửi OTP')
      }
    } catch (err) {
      setError(err.message || 'Lỗi gửi OTP')
    } finally {
      setLoading(false)
    }
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setError('')
    setSuccess('')

    if (step === 1) {
      await handleSendOtp()
      return
    }

    if (!otp || otp.length !== 6) {
      setError('Vui lòng nhập mã OTP 6 số')
      return
    }
    if (password !== confirmPassword) {
      setError('Mật khẩu xác nhận không khớp')
      return
    }
    if (password.length < 6) {
      setError('Mật khẩu phải có ít nhất 6 ký tự')
      return
    }

    setLoading(true)
    try {
      const data = await authAPI.resetPassword({ token: otpToken, otp, password })
      if (data.status === 'success') {
        setSuccess(data.message || 'Đặt lại mật khẩu thành công')
        setTimeout(() => onBackToLogin?.(), 2000)
      } else {
        setError(data.message || 'Đặt lại mật khẩu thất bại')
      }
    } catch (err) {
      setError(err.message || 'Lỗi đặt lại mật khẩu')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="fixed inset-0 z-[60] flex items-center justify-center p-4">
      <div className="absolute inset-0 bg-black/50" onClick={onClose}></div>

      <div className="relative bg-white rounded-xl shadow-lg w-full max-w-sm p-6">
        {onClose && (
          <button
            onClick={onClose}
            className="absolute top-3 right-3 w-10 h-10 flex items-center justify-center text-red-400 hover:text-red-600 hover:bg-red-50 rounded-full text-4xl border-2 border-red-200 hover:border-red-300 transition-all"
          >
            ×
          </button>
        )}

        <h2 className="text-xl font-bold text-gray-900 mb-1">Quên mật khẩu</h2>
        <p className="text-gray-500 text-sm mb-5">
          {step === 1
            ? 'Nhập email tài khoản để nhận mã OTP đặt lại mật khẩu'
            : 'Nhập mã OTP và mật khẩu mới'}
        </p>

        <form onSubmit={handleSubmit} className="space-y-3">
          {step === 1 ? (
            <div>
              <label className="block text-gray-700 text-sm font-medium mb-1">Email</label>
              <input
                type="email"
                value={email}
                onChange={(e) => { setEmail(e.target.value); setError('') }}
                placeholder="email@example.com"
                className="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none text-sm text-gray-900 bg-white"
                required
              />
            </div>
          ) : (
            <>
              <div>
                <label className="block text-gray-700 text-sm font-medium mb-1">Mã OTP</label>
                <input
                  type="text"
                  value={otp}
                  onChange={(e) => { setOtp(e.target.value.replace(/\D/g, '').slice(0, 6)); setError('') }}
                  placeholder="••••••"
                  className="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none text-sm text-gray-900 bg-white text-center tracking-[0.5em]"
                  maxLength={6}
                  required
                />
              </div>
              <div>
                <label className="block text-gray-700 text-sm font-medium mb-1">Mật khẩu mới</label>
                <input
                  type="password"
                  value={password}
                  onChange={(e) => { setPassword(e.target.value); setError('') }}
                  placeholder="Ít nhất 6 ký tự"
                  className="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none text-sm text-gray-900 bg-white"
                  required
                />
              </div>
              <div>
                <label className="block text-gray-700 text-sm font-medium mb-1">Xác nhận mật khẩu</label>
                <input
                  type="password"
                  value={confirmPassword}
                  onChange={(e) => { setConfirmPassword(e.target.value); setError('') }}
                  placeholder="Nhập lại mật khẩu mới"
                  className="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none text-sm text-gray-900 bg-white"
                  required
                />
              </div>
            </>
          )}

          {error && <p className="text-red-500 text-sm">{error}</p>}
          {success && <p className="text-green-600 text-sm">{success}</p>}

          <button
            type="submit"
            disabled={loading}
            className="w-full py-2.5 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 disabled:opacity-60 text-sm"
          >
            {loading
              ? 'Đang xử lý...'
              : step === 1
                ? 'Gửi mã OTP'
                : 'Đặt lại mật khẩu'}
          </button>
        </form>

        {step === 2 && (
          <p className="text-center text-gray-500 text-sm mt-4">
            <button
              type="button"
              onClick={handleSendOtp}
              disabled={countdown > 0 || loading}
              className="text-red-600 font-medium hover:underline disabled:text-gray-400"
            >
              {countdown > 0 ? `Gửi lại sau ${countdown}s` : 'Gửi lại mã OTP'}
            </button>
          </p>
        )}

        <p className="text-center text-gray-500 text-sm mt-4">
          <button onClick={onBackToLogin} className="text-red-600 font-medium hover:underline">
            ← Quay lại đăng nhập
          </button>
        </p>
      </div>
    </div>
  )
}
