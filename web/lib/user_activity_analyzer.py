#!/usr/bin/env python3
"""
Hotspot User Activity Analyzer
Author: Junerie N. Vicoy

This script connects to a MikroTik router and extracts user activity data
including websites visited and bandwidth usage for each hotspot user.
"""

import json
import os
from datetime import datetime
import sys
import socket
import ssl

class MikrotikAPI:
    def __init__(self, host, username, password, port=8728, use_ssl=False):
        """
        Initialize the MikroTik API client
        
        Args:
            host (str): MikroTik IP address
            username (str): API username
            password (str): API password
            port (int): API port (default 8728 for non-SSL)
            use_ssl (bool): Whether to use SSL connection
        """
        self.host = host
        self.username = username
        self.password = password
        self.port = port
        self.use_ssl = use_ssl
        self.socket = None
        self.connected = False
        
    def connect(self):
        """Connect to the MikroTik API"""
        try:
            # Create socket
            if self.use_ssl:
                self.socket = socket.create_connection((self.host, self.port))
                context = ssl.create_default_context()
                context.check_hostname = False
                context.verify_mode = ssl.CERT_NONE
                self.socket = context.wrap_socket(self.socket, server_hostname=self.host)
            else:
                self.socket = socket.create_connection((self.host, self.port))
            
            # Set timeout
            self.socket.settimeout(10)
            
            # Login
            self._send('/login')
            self._send('=name=' + self.username)
            self._send('=password=' + self.password, True)
            
            response = self._read()
            if response and response[0] == '!done':
                self.connected = True
                return True
            else:
                self.connected = False
                return False
                
        except Exception as e:
            print(f"Connection failed: {str(e)}")
            self.connected = False
            return False
    
    def disconnect(self):
        """Disconnect from the MikroTik API"""
        if self.socket:
            try:
                self.socket.close()
            except:
                pass
        self.connected = False
        self.socket = None
    
    def _encode_length(self, length):
        """Encode length for MikroTik API protocol"""
        if length < 0x80:
            return bytes([length])
        elif length < 0x4000:
            length |= 0x8000
            return bytes([(length >> 8) & 0xFF, length & 0xFF])
        elif length < 0x200000:
            length |= 0xC00000
            return bytes([(length >> 16) & 0xFF, (length >> 8) & 0xFF, length & 0xFF])
        elif length < 0x10000000:
            length |= 0xE0000000
            return bytes([(length >> 24) & 0xFF, (length >> 16) & 0xFF, 
                         (length >> 8) & 0xFF, length & 0xFF])
        else:
            return bytes([0xF0, (length >> 24) & 0xFF, (length >> 16) & 0xFF, 
                         (length >> 8) & 0xFF, length & 0xFF])
    
    def _send(self, command, last=False):
        """Send command to MikroTik API"""
        if not self.connected or not self.socket:
            return False
            
        try:
            data = command.encode('utf-8')
            self.socket.send(self._encode_length(len(data)))
            self.socket.send(data)
            
            if last:
                self.socket.send(b'\x00')
            return True
        except Exception as e:
            print(f"Send failed: {str(e)}")
            return False
    
    def _read(self):
        """Read response from MikroTik API"""
        if not self.connected or not self.socket:
            return None
            
        try:
            response = []
            while True:
                # Read length
                b = self.socket.recv(1)
                if not b:
                    break
                    
                length = ord(b)
                if length & 0x80:
                    if (length & 0xC0) == 0x80:
                        length = ((length & 0x3F) << 8) + ord(self.socket.recv(1))
                    elif (length & 0xE0) == 0xC0:
                        length = ((length & 0x1F) << 8) + ord(self.socket.recv(1))
                        length = (length << 8) + ord(self.socket.recv(1))
                    elif (length & 0xF0) == 0xE0:
                        length = ((length & 0x0F) << 8) + ord(self.socket.recv(1))
                        length = (length << 8) + ord(self.socket.recv(1))
                        length = (length << 8) + ord(self.socket.recv(1))
                    else:
                        length = ord(self.socket.recv(1))
                        length = (length << 8) + ord(self.socket.recv(1))
                        length = (length << 8) + ord(self.socket.recv(1))
                        length = (length << 8) + ord(self.socket.recv(1))
                
                # Read data
                if length > 0:
                    data = self.socket.recv(length)
                    response.append(data.decode('utf-8'))
                
                # Check for end
                if length == 0:
                    break
                    
            return response
        except Exception as e:
            print(f"Read failed: {str(e)}")
            return None
    
    def _parse_response(self, response):
        """Parse MikroTik API response"""
        if not response:
            return []
            
        parsed = []
        current = None
        
        for item in response:
            if item in ['!re', '!done', '!trap', '!fatal']:
                if item == '!re':
                    current = {}
                    parsed.append(current)
                elif item == '!done':
                    break
            elif item != '!trap' and item != '!fatal' and current is not None:
                # Parse key=value pairs
                if '=' in item:
                    parts = item.split('=', 2)
                    if len(parts) == 3:
                        key = parts[1]
                        value = parts[2]
                        current[key] = value
        
        return parsed

    def execute(self, command, params=None):
        """
        Execute command on MikroTik API
        
        Args:
            command (str): Command to execute
            params (dict): Parameters for the command
            
        Returns:
            list: Parsed response
        """
        if not self.connected:
            return None
            
        try:
            # Send command
            self._send(command, not params)
            
            # Send parameters
            if params:
                for key, value in params.items():
                    if key.startswith('?'):
                        self._send(key + '=' + str(value), False)
                    else:
                        self._send('=' + key + '=' + str(value), False)
                self._send('', True)
            
            # Read response
            response = self._read()
            return self._parse_response(response)
        except Exception as e:
            print(f"Execute failed: {str(e)}")
            return None

class MikrotikHotspotAnalyzer:
    def __init__(self, host, username, password, port=8728, use_ssl=False):
        """
        Initialize the analyzer with MikroTik connection details
        
        Args:
            host (str): MikroTik IP address
            username (str): API username
            password (str): API password
            port (int): API port (default 8728 for non-SSL)
            use_ssl (bool): Whether to use SSL connection
        """
        self.host = host
        self.username = username
        self.password = password
        self.port = port
        self.use_ssl = use_ssl
        self.api = MikrotikAPI(host, username, password, port, use_ssl)
        
        # Common application port mappings
        self.app_ports = {
            '53': 'DNS',
            '80': 'HTTP/Web',
            '443': 'HTTPS/Web',
            '5222': 'WhatsApp/Messenger',
            '5223': 'WhatsApp/Messenger',
            '5228': 'Google Services',
            '5242': 'Viber',
            '3478': 'Discord/STUN',
            '3479': 'Discord',
            '19302': 'Google Meet',
            '19303': 'Google Meet',
            '5060': 'VoIP/SIP',
            '5061': 'VoIP/SIP'
        }
        
        # Common application hostnames with more specific patterns
        self.app_hosts = {
            # Social Media
            'facebook': 'Facebook',
            'fbcdn': 'Facebook',
            'instagram': 'Instagram',
            'whatsapp': 'WhatsApp',
            'messenger': 'Facebook Messenger',
            
            # Video/Streaming
            'youtube': 'YouTube',
            'youtu.be': 'YouTube',
            'netflix': 'Netflix',
            'spotify': 'Spotify',
            'twitch': 'Twitch',
            
            # Google Services
            'google': 'Google Services',
            'gmail': 'Gmail',
            'gstatic': 'Google Services',
            'gvt1': 'Google Services',
            'gvt2': 'Google Services',
            
            # Twitter/X
            'twitter': 'Twitter/X',
            'x.com': 'Twitter/X',
            
            # TikTok
            'tiktok': 'TikTok',
            'tiktokcdn': 'TikTok',
            
            # Snapchat
            'snapchat': 'Snapchat',
            
            # Discord
            'discord': 'Discord',
            
            # Telegram
            'telegram': 'Telegram',
            
            # Skype
            'skype': 'Skype',
            
            # Zoom
            'zoom': 'Zoom',
            
            # Microsoft
            'microsoft': 'Microsoft Services',
            'office': 'Microsoft Office',
            'onedrive': 'OneDrive',
            'live.com': 'Microsoft Services',
            
            # Apple
            'apple': 'Apple Services',
            'icloud': 'iCloud',
            
            # Amazon
            'amazon': 'Amazon Services',
            'aws': 'Amazon Web Services'
        }
        
    def connect(self):
        """Connect to the MikroTik API"""
        return self.api.connect()
        
    def disconnect(self):
        """Disconnect from the MikroTik API"""
        self.api.disconnect()
        
    def get_active_users(self):
        """
        Get list of currently active hotspot users
        
        Returns:
            list: List of active users with connection details
        """
        try:
            users = self.api.execute('/ip/hotspot/active/print')
            return users if users else []
        except Exception as e:
            print(f"Error getting active users: {str(e)}")
            return []
            
    def get_firewall_connections(self):
        """
        Get firewall connection tracking data
        
        Returns:
            list: List of active connections with destination info
        """
        try:
            connections = self.api.execute('/ip/firewall/connection/print')
            return connections if connections else []
        except Exception as e:
            print(f"Error getting firewall connections: {str(e)}")
            return []
            
    def identify_application(self, dst_host, dst_ip, dst_port, protocol):
        """
        Identify application based on hostname, IP, or port
        
        Args:
            dst_host (str): Destination hostname
            dst_ip (str): Destination IP address
            dst_port (str): Destination port
            protocol (str): Protocol (tcp/udp)
            
        Returns:
            str: Application name
        """
        # Check hostname-based identification first
        if dst_host:
            host_lower = dst_host.lower()
            for keyword, name in self.app_hosts.items():
                if keyword in host_lower:
                    return name
                    
        # If not identified by hostname, check for known service IPs
        if dst_ip:
            # Check for known service IP patterns
            if dst_ip in ['8.8.8.8', '8.8.4.4']:
                return 'Google DNS'
            elif dst_ip in ['1.1.1.1', '1.0.0.1']:
                return 'Cloudflare DNS'
            elif dst_ip.startswith('142.250.') or dst_ip.startswith('172.217.') or dst_ip.startswith('74.125.'):
                # Google IP ranges
                return 'Google Services'
            elif dst_ip.startswith('157.240.') or dst_ip.startswith('31.13.'):
                # Facebook IP ranges
                return 'Facebook'
            elif dst_ip.startswith('185.60.'):
                # Instagram IP ranges
                return 'Instagram'
            elif dst_ip.startswith('18.208.'):
                # WhatsApp IP ranges
                return 'WhatsApp'
            elif dst_ip.startswith('104.18.') or dst_ip.startswith('104.19.'):
                # Cloudflare (used by many services)
                return 'Web Service'
                
        # If not identified by IP, check port with more detailed logic
        if dst_port:
            # More detailed port-based identification
            if dst_port in self.app_ports:
                return self.app_ports[dst_port]
            elif dst_port >= '52000' and dst_port <= '52999':
                return 'Gaming/Streaming'
            elif dst_port >= '1024' and dst_port <= '65535':
                return f"Port {dst_port} Service"
            else:
                return f"Port {dst_port} Service"
                
        # If still not identified, use protocol
        if protocol:
            return f"{protocol.upper()} Service"
            
        return 'Unknown Application'
        
    def extract_application_activity(self, connections, active_user_ips):
        """
        Extract application activity from firewall connections for active users only
        
        Args:
            connections (list): List of firewall connections
            active_user_ips (dict): Dictionary of active user IPs for filtering
            
        Returns:
            dict: Dictionary mapping user IPs to application activities
        """
        user_activities = {}
        
        for conn in connections:
            try:
                # Get source IP (remove port)
                src_address = conn.get('src-address', '')
                if ':' in src_address:
                    src_address = src_address.split(':')[0]  # Remove port
                    
                # Only process outbound connections from ACTIVE users
                if not src_address or src_address not in active_user_ips:
                    continue
                    
                # Get destination info
                dst_address = conn.get('dst-address', '')
                dst_host = conn.get('dst-host', '')
                protocol = conn.get('protocol', 'unknown').upper()
                
                # Extract IP and port from destination address
                dst_ip = ''
                dst_port = ''
                if dst_address and ':' in dst_address:
                    parts = dst_address.split(':')
                    dst_ip = parts[0]
                    dst_port = parts[1]
                elif dst_address:
                    dst_ip = dst_address
                    
                # Identify application
                app_name = self.identify_application(dst_host, dst_ip, dst_port, protocol.lower())
                
                # Initialize user activity array if not exists
                if src_address not in user_activities:
                    user_activities[src_address] = []
                
                # Limit to 50 activities per user to avoid huge data
                if len(user_activities[src_address]) < 50:
                    user_activities[src_address].append({
                        'application': app_name,
                        'dst_host': dst_host if dst_host else 'N/A',
                        'dst_address': dst_address,
                        'dst_port': dst_port,
                        'dst_ip': dst_ip,
                        'protocol': protocol,
                        'bytes': conn.get('orig-bytes', conn.get('bytes', '0')),
                        'packets': conn.get('orig-packets', conn.get('packets', '0')),
                        'time': datetime.now().strftime('%H:%M:%S')
                    })
            except Exception as e:
                # Skip malformed entries
                print(f"Error processing connection: {str(e)}")
                continue
                
        return user_activities
        
    def analyze_user_activity(self):
        """
        Main method to analyze all user activity
        
        Returns:
            dict: Comprehensive user activity data
        """
        print("Connecting to MikroTik router...")
        if not self.connect():
            return None
            
        try:
            print("Retrieving active users...")
            active_users = self.get_active_users()
            
            # Create a map of active user IPs for quick lookup
            active_user_ips = {}
            for user in active_users:
                ip = user.get('address')
                if ip:
                    active_user_ips[ip] = user
            
            print("Retrieving firewall connections...")
            firewall_connections = self.get_firewall_connections()
            
            print("Analyzing application activity...")
            application_activity = self.extract_application_activity(firewall_connections, active_user_ips)
            
            # Combine all data
            activity_data = {
                "timestamp": datetime.now().isoformat(),
                "active_users": active_users,
                "application_activity": application_activity
            }
            
            return activity_data
        finally:
            self.disconnect()
        
    def save_activity_data(self, data, filepath):
        """
        Save activity data to JSON file
        
        Args:
            data (dict): Activity data to save
            filepath (str): Output file path
        """
        try:
            with open(filepath, 'w') as f:
                json.dump(data, f, indent=2)
            print(f"Data saved to {filepath}")
            return True
        except Exception as e:
            print(f"Error saving data: {str(e)}")
            return False

def main():
    # Configuration - these should match your MikroTik settings
    # Set these as environment variables (MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)
    HOST = os.environ.get("MT_SERVER", "192.168.88.1")
    USERNAME = os.environ.get("MT_USERNAME", "admin")
    PASSWORD = os.environ.get("MT_PASSWORD", "")
    PORT = int(os.environ.get("MT_PORT", "8728"))
    
    # Output file path (relative to the web directory)
    OUTPUT_FILE = os.path.join(os.path.dirname(__file__), "user_activity_data.json")
    
    # Create analyzer instance
    analyzer = MikrotikHotspotAnalyzer(
        host=HOST,
        username=USERNAME,
        password=PASSWORD,
        port=PORT
    )
    
    # Analyze activity
    activity_data = analyzer.analyze_user_activity()
    
    if activity_data:
        # Save to file
        if analyzer.save_activity_data(activity_data, OUTPUT_FILE):
            print("User activity analysis completed successfully")
            return 0
        else:
            print("Failed to save user activity data")
            return 1
    else:
        print("Failed to analyze user activity")
        return 1

if __name__ == "__main__":
    sys.exit(main())