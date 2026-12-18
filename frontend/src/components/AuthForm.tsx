import { useState } from 'react'
import { login, register } from '../services/authService'
import type { AuthUser } from '../types'

interface AuthFormProps {
    onAuthenticated: (user: AuthUser) => void
}

function AuthForm({ onAuthenticated }: AuthFormProps) {
    const [isRegistering, setIsRegistering] = useState(false)
    const [name, setName] = useState('')
    const [email, setEmail] = useState('')
    const [password, setPassword] = useState('')
    const [passwordConfirmation, setPasswordConfirmation] = useState('')
    const [error, setError] = useState('')
    const [loading, setLoading] = useState(false)

    const handleSubmit = async (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault()
        setError('')
        setLoading(true)

        try {
            const response = isRegistering
              ? await register({
                    name,
                    email,
                    password,
                    password_confirmation: passwordConfirmation,
                })
              : await login({ email, password })

            onAuthenticated(response.user)
        } catch (error: any) {
            setError(
                error.response?.data?.message ||
                  'Nepavyko prisijungti. Patikrinkite duomenis.',
            )
        } finally {
            setLoading(false)
        }
    }

    return (
        <section className="auth-section" id="auth">
            <div className="auth-card">
                <p className="eyebrow">SVEIKI ATVYKĘ Į ÉLÉA</p>

                <h2>{isRegistering ? 'Sukurkite paskyrą' : 'Prisijunkite'}</h2>

                <p>
                    {isRegistering
                      ? 'Registruokitės ir rezervuokite grožio procedūras.'
                      : 'Prisijunkite, kad galėtumėte rezervuoti vizitą.'}
                </p>

                <form onSubmit={handleSubmit}>
                    {isRegistering && (
                        <div className="form-group">
                            <label htmlFor="authName">Vardas *</label>
                            <input
                              id="auth-name"
                              type="text"
                              value={name}
                              onChange={(event) => setName(event.target.value)}
                              required
                            />
                        </div>
                    )}

                    <div className="form-group">
                        <label htmlFor="authEmail">El. paštas *</label>
                        <input
                          id="authEmail"
                          type="email"
                          value={email}
                          onChange={(event) => setEmail(event.target.value)}
                          required
                        />
                    </div>

                    <div className="form-group">
                        <label htmlFor="authPassword">Slaptažodis *</label>
                        <input
                          id="authPassword"
                          type="password"
                          value={password}
                          onChange={(event) => setPassword(event.target.value)}
                          minLength={8}
                          required
                        />
                    </div>

                    {isRegistering && (
                        <div className="form-group">
                            <label htmlFor="passwordConfirmation">
                                Pakartokite slaptažodį *
                            </label>
                            <input
                              id="passwordConfirmation"
                              type="password"
                              value={passwordConfirmation}
                              onChange={(event) =>
                                setPasswordConfirmation(event.target.value)
                              }
                              minLength={8}
                              required
                            />
                        </div>
                    )}

                    {error && <p className="booking-feedback error">{error}</p>}

                    <button
                      type="submit"
                      className="primary-button"
                      disabled={loading}
                    >
                        {loading
                          ? 'Prašome palaukti...'
                          : isRegistering
                            ? 'Registruotis'
                            : 'Prisijungti'}
                    </button>
                </form>

                <button
                  type="button"
                  className="auth-switch"
                  onClick={() => {
                    setIsRegistering(!isRegistering)
                    setError('')
                  }}
                >
                    {isRegistering
                      ? 'Jau turite paskyrą? Prisijunkite'
                      : 'Neturite paskyros? Registruokitės'}
                </button>
            </div>
        </section>
    )
}

export default AuthForm