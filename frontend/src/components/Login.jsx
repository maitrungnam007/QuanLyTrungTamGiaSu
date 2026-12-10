import { useState, useEffect } from 'react'
import { authAPI } from '../api/authApi'
import ForgotPassword from './ForgotPassword'

export default function Login({
  onSwitchToRegister,
  onLoginSuccess,
  onClose,
  mode = 'user',
}) {
  const [formData, setFormData] = useState(() => {
    const saved = sessionStorage.getItem('loginForm')
    return saved ? JSON.parse(saved) : { identifier: '', password: '' }
  })
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [showForgot, setShowForgot] = useState(false)
  const isAdminMode = mode === 'admin'

  useEffect(() => {
    sessionStorage.setItem('loginForm', JSON.stringify(formData))
  }, [formData])

  const clearFormData = () => sessionStorage.removeItem('loginForm')

  const isEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
  const isPhone = (value) => /^(0|\+84)[0-9]{9,10}$/.test(value.replace(/\s/g, ''))

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value })
    setError('')
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setLoading(true)
    setError('')

    const identifier = formData.identifier.trim()
    
    if (!isEmail(identifier) && !isPhone(identifier)) {
      setError('Vui lòng nhập email hoặc số điện thoại hợp lệ')
      setLoading(false)
      return
    }

    const loginData = { password: formData.password }
    if (isEmail(identifier)) {
      loginData.email = identifier
    } else {
      loginData.phone = identifier.replace(/\s/g, '')
    }

    try {
      const data = await authAPI.login(loginData)
      if (data.status === 'success') {
        if (isAdminMode && data.data?.user?.role !== 'admin') {
          setError('Tài khoản này không có quyền truy cập trang quản trị')
          return
        }

        clearFormData()
        localStorage.setItem('token', data.data.token)
        localStorage.setItem('user', JSON.stringify(data.data.user))
        sessionStorage.setItem('auth_session_active', '1')
        onLoginSuccess?.(data.data)
      } else {
        setError(data.message || 'Đăng nhập thất bại')
      }
    } catch (err) {
      setError(err.message || 'Không thể kết nối đến server')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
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

        <h2 className="text-xl font-bold text-gray-900 mb-1">
          {isAdminMode ? 'Đăng nhập Admin' : 'Đăng nhập'}
        </h2>
        <p className="text-gray-500 text-sm mb-5">
          {isAdminMode ? 'Cổng quản trị hệ thống' : 'Chào mừng bạn trở lại'}
        </p>

        <form onSubmit={handleSubmit} className="space-y-3">
          <div>
            <label className="block text-gray-700 text-sm font-medium mb-1">
              {isAdminMode ? 'Email admin' : 'Email hoặc Số điện thoại'}
            </label>
            <input
              type="text"
              name="identifier"
              value={formData.identifier}
              onChange={handleChange}
              placeholder={isAdminMode ? 'admin@example.com' : 'email@example.com'}
              className="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none text-sm text-gray-900 bg-white"
              required
            />
          </div>

          <div>
            <div className="flex items-center justify-between mb-1">
              <label className="block text-gray-700 text-sm font-medium">Mật khẩu</label>
              {!isAdminMode && (
                <button
                  type="button"
                  onClick={() => setShowForgot(true)}
                  className="text-red-600 text-sm font-medium hover:underline"
                >
                  Quên mật khẩu?
                </button>
              )}
            </div>
            <input
              type="password"
              name="password"
              value={formData.password}
              onChange={handleChange}
              placeholder="••••••••"
              className="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none text-sm text-gray-900 bg-white"
              required
            />
          </div>

          {error && <p className="text-red-500 text-sm">{error}</p>}

          <button
            type="submit"
            disabled={loading}
            className="w-full py-2.5 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 disabled:opacity-60 text-sm"
          >
            {loading ? 'Đang xử lý...' : 'Đăng nhập'}
          </button>
        </form>

        {!isAdminMode && onSwitchToRegister && (
          <p className="text-center text-gray-500 text-sm mt-5">
            Chưa có tài khoản?{' '}
            <button onClick={onSwitchToRegister} className="text-red-600 font-medium hover:underline">
              Đăng ký
            </button>
          </p>
        )}
      </div>

      {showForgot && (
        <ForgotPassword
          onClose={() => setShowForgot(false)}
          onBackToLogin={() => setShowForgot(false)}
        />
      )}
    </div>
  )
}
