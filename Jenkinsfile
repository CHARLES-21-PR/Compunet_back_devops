pipeline {
    agent any

    environment {
        IP_PROD = '18.118.72.127'          // IP Pública de tu Backend
        USER_AWS = 'ubuntu'
        SSH_CRED_ID = 'aws-pem-back'       // ID de la credencial .pem del backend en Jenkins
        RUTA_DESTINO = '/home/ubuntu/Compunet_back_devops'
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('Desplegar a AWS Backend (Producción)') {
            steps {
                withCredentials([sshUserPrivateKey(credentialsId: env.SSH_CRED_ID, keyFileVariable: 'KEY_PATH')]) {
                    
                    // 1. Limpiamos permisos heredados en Windows para la llave del backend
                    bat 'icacls "%KEY_PATH%" /inheritance:r /remove "Usuarios"'
                    bat 'icacls "%KEY_PATH%" /grant:r "SYSTEM":R "Administradores":R'
                    
                    // 2. Conexión SSH directa a la IP pública del Backend
                    bat """
                        ssh -i "%KEY_PATH%" -o StrictHostKeyChecking=no ${env.USER_AWS}@${env.IP_PROD} "cd ${env.RUTA_DESTINO} && export GIT_TERMINAL_PROMPT=0 && git pull origin main && sudo docker compose build --no-cache && sudo docker compose up -d --force-recreate"
                    """
                }
            }
        }
    }

    post {
        success {
            echo '¡Despliegue del Backend de Laravel completado con éxito!'
        }
        failure {
            echo 'Hubo un fallo en el pipeline del Backend. Revisa los logs superiores.'
        }
    }
}