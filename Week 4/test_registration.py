import uuid
import requests

BASE_URL = "http://localhost/detourdash/register.php"


def test_registration_success_redirects_to_login():
    unique_email = f"student_{uuid.uuid4().hex[:8]}@eac.edu.ph"
    payload = {
        "full_name": "Juan Dela Cruz",
        "email": unique_email,
        "password": "Password123"
    }
    response = requests.post(BASE_URL, data=payload, allow_redirects=False)
    assert response.status_code == 302
    assert "login.php" in response.headers.get("Location", "")


def test_duplicate_email_rejected():
    email = f"duplicate_{uuid.uuid4().hex[:8]}@eac.edu.ph"
    payload = {"full_name": "Alex Mendoza", "email": email, "password": "Password123"}

    requests.post(BASE_URL, data=payload)
    second_attempt = requests.post(BASE_URL, data=payload)

    assert second_attempt.status_code == 200
    assert "already registered" in second_attempt.text


def test_invalid_email_format_rejected():
    payload = {
        "full_name": "Alex Mendoza",
        "email": "invalid-email-format",
        "password": "Password123"
    }
    response = requests.post(BASE_URL, data=payload)
    assert response.status_code == 200
    assert "valid email address" in response.text


def test_weak_password_rejected():
    payload = {
        "full_name": "Alex Mendoza",
        "email": f"weak_{uuid.uuid4().hex[:8]}@eac.edu.ph",
        "password": "short"
    }
    response = requests.post(BASE_URL, data=payload)
    assert response.status_code == 200
    assert "at least 8 characters" in response.text